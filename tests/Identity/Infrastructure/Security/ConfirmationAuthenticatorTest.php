<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Security;

use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditKind;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use SensitiveParameter;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Clock\MockClock;

/**
 * A session that is not recent, such as one kept by "stay logged in", proves the member with the password before a
 * sensitive action; ConfirmationByCodeTest covers the code from the mail.
 */
#[Group('functional')]
final class ConfirmationAuthenticatorTest extends PasswordLoginTestCase
{
    #[Test]
    public function it_makes_the_session_of_the_member_recent_with_the_right_password(): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        self::withPassword($member);
        $this->assertFalse(self::probe($client)['recent'] ?? null);

        self::confirm($client, self::PASSWORD);

        self::assertResponseStatusCodeSame(204);
        $this->assertSame(['memberId' => $member->id()->toRfc4122(), 'roles' => ['walker'], 'channel' => 'web', 'recent' => true], self::probe($client));
        $this->assertSame([], self::service(RecordingAuditTrail::class)->recorded);
    }

    /**
     * A copy of the session from before the confirmation would otherwise be recent along with it.
     */
    #[Test]
    public function it_gives_the_confirmed_session_a_new_id_and_ends_the_earlier_one(): void
    {
        $client = self::client();
        self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD);
        self::service(MockClock::class)->modify('+16 minutes');
        $copy = \array_values($client->getCookieJar()->all());

        self::confirm($client, self::PASSWORD);

        $confirmed = self::probe($client)['recent'] ?? null;
        self::useCookies($client, $copy);
        $client->request('GET', '/api/v1/_probe-identity');
        $this->assertSame([true, 401], [$confirmed, $client->getResponse()->getStatusCode()]);
    }

    #[Test]
    public function it_refuses_a_wrong_password_records_the_failure_and_keeps_the_session_as_it_was(): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        self::withPassword($member);

        self::confirm($client, 'lantaarn-paal-43', ip: '192.0.2.57');

        self::assertResponseStatusCodeSame(401);
        $this->assertSame('urn:buurtpreventie:problem:login_failed', self::json($client)['type'] ?? null);
        $this->assertEquals(
            [new AuditedAction(
                'account.login_failed',
                'member',
                $member->id(),
                [
                    'ip' => ['old' => null, 'new' => '192.0.2.0'],
                    'method' => ['old' => null, 'new' => 'password'],
                ],
                AuditKind::Login,
            )],
            self::service(RecordingAuditTrail::class)->recorded,
        );
        $this->assertSame([$member->id()->toRfc4122(), false], [self::probe($client)['memberId'] ?? null, self::probe($client)['recent'] ?? null]);
    }

    /**
     * A mistyped password is no reason to end "stay logged in" on this device.
     */
    #[Test]
    public function it_keeps_the_member_logged_in_after_the_browser_closes_when_the_password_is_wrong(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);

        self::confirm($client, 'lantaarn-paal-43');

        self::assertResponseStatusCodeSame(401);
        $this->assertNotNull(self::rememberMeCookie($client));
    }

    /**
     * Each refusal adds an entry to the audit log, so no attempt may escape the limit.
     */
    #[Test]
    public function it_limits_attempts_with_a_password_too_long_to_check_like_any_other(): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        self::withPassword($member);

        $statuses = [];
        for ($attempt = 1; $attempt <= 6; ++$attempt) {
            self::confirm($client, \str_repeat('a', 4097));
            $statuses[] = $client->getResponse()->getStatusCode();
        }

        $this->assertSame([401, 401, 401, 401, 401, 429], $statuses);
    }

    #[Test]
    public function it_refuses_a_password_of_a_member_who_has_none(): void
    {
        $client = self::client();
        self::actingAs($client);

        self::confirm($client, self::PASSWORD);

        self::assertResponseStatusCodeSame(401);
        $this->assertSame('urn:buurtpreventie:problem:login_failed', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_refuses_a_confirmation_without_a_session(): void
    {
        $client = self::client();

        self::confirm($client, self::PASSWORD);

        self::assertResponseStatusCodeSame(401);
        $this->assertSame('urn:buurtpreventie:problem:unauthorized', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_refuses_a_body_that_is_no_json_as_a_bad_request(): void
    {
        $client = self::client();

        $client->request('POST', '/api/v1/auth/confirm', content: 'code=48291375');

        self::assertResponseStatusCodeSame(400);
    }

    private static function confirm(KernelBrowser $client, #[SensitiveParameter] string $password, string $ip = '127.0.0.1'): void
    {
        $client->jsonRequest('POST', '/api/v1/auth/confirm', ['password' => $password], ['REMOTE_ADDR' => $ip]);
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function probe(KernelBrowser $client): array
    {
        $client->request('GET', '/api/v1/_probe-identity');

        return self::json($client);
    }
}
