<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Security;

use App\Identity\Domain\PasswordHasher;
use App\Membership\UseCase\DeactivateMember\DeactivateMember;
use App\Membership\UseCase\DeactivateMember\DeactivateMemberHandler;
use App\Membership\UseCase\ReactivateMember\ReactivateMember;
use App\Membership\UseCase\ReactivateMember\ReactivateMemberHandler;
use App\Shared\Domain\Actor;
use App\Shared\Domain\Channel;
use App\Shared\Domain\Role;
use App\Shared\Infrastructure\Security\RunAs;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Support\InMemoryKernel;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpKernel\Kernel;

/**
 * "Stay logged in": a signed cookie that starts a new session for 90 days, until the member sets a new password.
 */
#[Group('functional')]
final class RememberMeTest extends PasswordLoginTestCase
{
    #[Test]
    public function it_sets_a_secure_http_only_cookie_for_90_days_when_the_member_asks(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::memberWithPassword();

        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);

        $cookie = self::rememberMeCookie($client);
        $this->assertNotNull($cookie);
        $this->assertSame([true, true, 'lax', '/'], [
            $cookie->isSecure(),
            $cookie->isHttpOnly(),
            \strtolower((string) $cookie->getSameSite()),
            $cookie->getPath(),
        ]);
        // @upgrade-8.4 Measure from NOW alone: Symfony 8.2 dates the cookie from the clock of the app, 7.4 from time().
        $issuedAt = Kernel::VERSION_ID >= 80_200 ? new DateTimeImmutable(InMemoryKernel::NOW)->getTimestamp() : \time();
        $days = ((int) $cookie->getExpiresTime() - $issuedAt) / 86_400;
        $this->assertTrue($days > 89.9 && $days <= 90, \sprintf('The cookie lasts %.2f days', $days));
    }

    /**
     * Only a cookie the host itself set over HTTPS, with `Path=/` and without a domain, may carry the `__Host-` prefix:
     * software on a sibling subdomain cannot plant its own remembered login for the member.
     */
    #[Test]
    public function it_names_the_cookie_so_that_only_this_host_can_set_it(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::memberWithPassword();

        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);

        $set = \array_values(\array_filter(
            $client->getResponse()->headers->all('set-cookie'),
            static fn(?string $cookie): bool => \str_starts_with((string) $cookie, '__Host-buurtpreventie_remember='),
        ));
        $this->assertCount(1, $set);
        $set = (string) $set[0];
        $this->assertSame([true, true, false], [
            \str_contains($set, '; path=/;'),
            \str_contains($set, '; secure'),
            \str_contains($set, '; domain='),
        ]);
    }

    #[Test]
    public function it_sets_no_cookie_without_the_wish(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::memberWithPassword();

        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: false);

        self::assertResponseStatusCodeSame(204);
        $this->assertNull(self::rememberMeCookie($client));
    }

    #[Test]
    public function it_starts_a_new_session_on_the_web_channel_from_the_cookie_that_is_not_recent(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        $jan = self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);

        self::endSession($client);
        $client->request('GET', '/api/v1/_probe-identity');

        self::assertResponseIsSuccessful();
        $this->assertSame(['memberId' => $jan->id()->toRfc4122(), 'roles' => ['walker'], 'channel' => 'web', 'recent' => false], self::json($client));
    }

    /**
     * A renewed cookie would let a copy that someone uses now and then work for ever.
     */
    #[Test]
    public function it_keeps_the_end_of_the_cookie_when_a_session_starts_from_it(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);
        $atLogin = self::rememberMeCookie($client)?->getValue();

        self::endSession($client);
        $client->request('GET', '/api/v1/_probe-identity');

        self::assertResponseIsSuccessful();
        $this->assertSame([], \array_filter(
            $client->getResponse()->headers->all('set-cookie'),
            static fn(?string $cookie): bool => \str_starts_with((string) $cookie, '__Host-buurtpreventie_remember='),
        ));
        $this->assertNotNull($atLogin);
        $this->assertSame($atLogin, self::rememberMeCookie($client)?->getValue());
    }

    /**
     * A session lasts as long as somebody uses it, so one that outlives the cookie would let a copy of the cookie work
     * past its 90 days. The browser drops the cookie at its end, which the test does by hand.
     *
     * @return iterable<string, array{string, int}>
     */
    public static function momentsAroundTheEnd(): iterable
    {
        yield 'a minute before the end' => ['-1 minute', 200];
        yield 'at the end' => ['+0 seconds', 401];
    }

    #[DataProvider('momentsAroundTheEnd')]
    #[Test]
    public function it_ends_a_session_from_the_cookie_together_with_the_cookie(string $fromTheEnd, int $status): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);
        $end = new DateTimeImmutable('@' . self::rememberMeCookie($client)?->getExpiresTime());
        self::endSession($client);
        $client->request('GET', '/api/v1/_probe-identity');
        self::assertResponseIsSuccessful();
        $client->getCookieJar()->expire('__Host-buurtpreventie_remember');
        $client->request('GET', '/api/v1/_probe-identity');

        self::service(MockClock::class)->modify($end->modify($fromTheEnd)->format(\DATE_ATOM));
        $client->request('GET', '/api/v1/_probe-identity');
        $client->request('GET', '/api/v1/_probe-identity');

        self::assertResponseStatusCodeSame($status);
    }

    #[Test]
    public function it_keeps_a_session_past_the_cookie_once_the_member_confirms_it(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);
        $end = new DateTimeImmutable('@' . self::rememberMeCookie($client)?->getExpiresTime());
        self::endSession($client);
        $client->request('GET', '/api/v1/_probe-identity');
        $client->jsonRequest('POST', '/api/v1/auth/confirm', ['password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(204);
        $client->getCookieJar()->expire('__Host-buurtpreventie_remember');

        self::service(MockClock::class)->modify($end->modify('+1 minute')->format(\DATE_ATOM));
        $client->request('GET', '/api/v1/_probe-identity');

        self::assertResponseIsSuccessful();
    }

    #[Test]
    public function it_takes_the_cookie_no_more_once_the_member_sets_a_new_password(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        $jan = self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);

        self::service(MockClock::class)->modify('+1 day');
        self::account($jan)->changePassword(self::service(PasswordHasher::class)->hash('een ander lang wachtwoord'), self::service(MockClock::class)->now());
        self::endSession($client);
        $client->request('GET', '/api/v1/_probe-identity');

        self::assertResponseStatusCodeSame(401);
    }

    #[Test]
    public function it_takes_the_cookie_no_more_after_the_member_was_deactivated_and_reactivated(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        $jan = self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);
        self::service(MockClock::class)->modify('+1 day');
        $admin = MemberFixture::stored(self::service(InMemoryMemberRepository::class), 'anna@example.org', 'Anna Smith', 'Anna S.', [Role::Admin]);

        self::service(RunAs::class)->member(new Actor($admin->id(), $admin->roles()), Channel::Web, static function () use ($jan): void {
            self::service(DeactivateMemberHandler::class)(new DeactivateMember($jan->id()->toRfc4122()));
            self::service(ReactivateMemberHandler::class)(new ReactivateMember($jan->id()->toRfc4122()));
        });
        self::endSession($client);
        $client->request('GET', '/api/v1/_probe-identity');

        self::assertResponseStatusCodeSame(401);
    }

    /**
     * Others behind the same IP address reach the limit too, such as on the Wi-Fi of a community centre.
     */
    #[Test]
    public function it_keeps_the_cookie_when_failed_logins_from_the_same_ip_address_reached_the_limit(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);
        $cookie = self::rememberMeCookie($client);
        $this->assertNotNull($cookie);
        $client->getCookieJar()->clear();
        for ($attempt = 1; $attempt <= 30; ++$attempt) {
            self::logIn($client, \sprintf('onbekend%d@example.org', $attempt), 'fout');
        }

        $client->getCookieJar()->set($cookie);
        $client->request('GET', '/api/v1/_probe-identity');

        self::assertResponseStatusCodeSame(401);
        $this->assertSame($cookie->getValue(), self::rememberMeCookie($client)?->getValue());
    }

    /**
     * A member who is logged in may open the link of an invitation that has ended.
     */
    #[Test]
    public function it_keeps_the_cookie_when_an_invitation_is_refused(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);
        $cookie = self::rememberMeCookie($client);
        $this->assertNotNull($cookie);

        $client->jsonRequest('POST', '/api/v1/auth/invitation', ['secret' => 'bpi_' . \str_repeat('0a', 32)]);

        self::assertResponseStatusCodeSame(401);
        $this->assertSame($cookie->getValue(), self::rememberMeCookie($client)?->getValue());
    }

    #[Test]
    public function it_clears_the_cookie_at_logout(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);

        $client->request('POST', '/api/v1/auth/logout');

        self::assertResponseStatusCodeSame(204);
        $this->assertNull(self::rememberMeCookie($client));
    }

    /**
     * As when the browser closes; the test environment names its mock session cookie MOCKSESSID.
     */
    private static function endSession(KernelBrowser $client): void
    {
        $client->getCookieJar()->expire('MOCKSESSID');
    }
}
