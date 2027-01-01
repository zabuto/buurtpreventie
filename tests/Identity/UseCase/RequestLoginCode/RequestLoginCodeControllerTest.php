<?php

declare(strict_types=1);

namespace App\Tests\Identity\UseCase\RequestLoginCode;

use App\Identity\Domain\ApiToken;
use App\Identity\Domain\TokenScope;
use App\Identity\Domain\TokenTerms;
use App\Shared\Domain\Notification;
use App\Tests\Identity\Fake\InMemoryApiTokenRepository;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Shared\Fake\RecordingNotifier;
use App\Tests\Support\ApiTestCase;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

#[Group('functional')]
final class RequestLoginCodeControllerTest extends ApiTestCase
{
    // @mago-expect lint:no-literal-password - a made-up secret the test presents
    private const string SECRET = 'bpt_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    #[Test]
    public function it_accepts_the_request_of_a_member_with_the_challenge_id_and_mails_the_code(): void
    {
        $client = self::client();
        $jan = MemberFixture::stored(self::service(InMemoryMemberRepository::class), 'jan@example.org', 'Jan Bakker', 'Jan B.');

        self::requestCode($client, 'jan@example.org');

        self::assertResponseStatusCodeSame(202);
        $this->assertSame(['challengeId' => '0123456789abcdef0123456789abcdef'], self::json($client));
        $this->assertEquals(
            [new Notification($jan->id(), 'account.login_code', ['code' => '4829 1375', 'minutes' => 60])],
            self::service(RecordingNotifier::class)->sent,
        );
    }

    #[Test]
    public function it_answers_an_unknown_address_exactly_like_a_known_one(): void
    {
        $client = self::client();

        self::requestCode($client, 'onbekend@example.org');

        self::assertResponseStatusCodeSame(202);
        $this->assertSame(['challengeId' => '0123456789abcdef0123456789abcdef'], self::json($client));
        $this->assertSame([], self::service(RecordingNotifier::class)->sent);
    }

    #[Test]
    public function it_refuses_a_request_without_an_address_as_invalid_input(): void
    {
        $client = self::client();

        $client->jsonRequest('POST', '/api/v1/auth/login-code', ['email' => '']);

        self::assertResponseStatusCodeSame(422);
        $this->assertSame('urn:buurtpreventie:problem:invalid_input', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_takes_three_requests_for_one_address_from_one_ip_address_within_an_hour_and_refuses_the_fourth(): void
    {
        $client = self::client();
        for ($request = 1; $request <= 3; ++$request) {
            self::requestCode($client, 'jan@example.org');
            self::assertResponseStatusCodeSame(202, \sprintf('request %d', $request));
        }

        self::requestCode($client, ' Jan@Example.org');

        self::assertResponseStatusCodeSame(429);
        $this->assertSame('urn:buurtpreventie:problem:too_many_requests', self::json($client)['type'] ?? null);
        $retryAfter = (int) $client->getResponse()->headers->get('Retry-After');
        // Rounded up to whole seconds, so the hour can show as 3601.
        $this->assertTrue($retryAfter > 0 && $retryAfter <= 3601, \sprintf('Retry-After %d is not seconds within the hour', $retryAfter));
    }

    /**
     * Refused requests do not count for the address, so one client that goes on asking leaves the member a code.
     */
    #[Test]
    public function it_takes_a_request_from_another_ip_address_when_one_client_used_up_its_own(): void
    {
        $client = self::client();
        for ($request = 1; $request <= 8; ++$request) {
            self::requestCode($client, 'jan@example.org', ip: '192.0.2.1');
        }

        self::requestCode($client, 'jan@example.org', ip: '192.0.2.2');

        self::assertResponseStatusCodeSame(202);
    }

    #[Test]
    public function it_takes_six_requests_for_one_address_from_all_ip_addresses_within_an_hour_and_refuses_the_seventh(): void
    {
        $client = self::client();
        for ($request = 1; $request <= 6; ++$request) {
            self::requestCode($client, 'jan@example.org', ip: \sprintf('192.0.2.%d', $request));
            self::assertResponseStatusCodeSame(202, \sprintf('request %d', $request));
        }

        self::requestCode($client, ' Jan@Example.org', ip: '192.0.2.7');

        self::assertResponseStatusCodeSame(429);
        self::requestCode($client, 'piet@example.org', ip: '192.0.2.7');
        self::assertResponseStatusCodeSame(202);
    }

    #[Test]
    public function it_takes_ten_requests_from_one_ip_address_within_an_hour_and_refuses_the_eleventh(): void
    {
        $client = self::client();
        for ($request = 1; $request <= 10; ++$request) {
            self::requestCode($client, \sprintf('lid%d@example.org', $request));
            self::assertResponseStatusCodeSame(202, \sprintf('request %d', $request));
        }

        self::requestCode($client, 'jan@example.org');

        self::assertResponseStatusCodeSame(429);
        self::requestCode($client, 'jan@example.org', ip: '192.0.2.99');
        self::assertResponseStatusCodeSame(202);
    }

    /**
     * An IPv6 client picks any address inside its own /64 network.
     */
    #[Test]
    public function it_counts_the_addresses_of_one_ipv6_network_together(): void
    {
        $client = self::client();
        for ($request = 1; $request <= 10; ++$request) {
            self::requestCode($client, \sprintf('lid%d@example.org', $request), ip: \sprintf('2001:db8:0:1::%d', $request));
            self::assertResponseStatusCodeSame(202, \sprintf('request %d', $request));
        }

        self::requestCode($client, 'jan@example.org', ip: '2001:db8:0:1::11');
        self::assertResponseStatusCodeSame(429);

        self::requestCode($client, 'jan@example.org', ip: '2001:db8:0:2::1');
        self::assertResponseStatusCodeSame(202);
    }

    /**
     * Anyone can ask for codes for an address, and a member who is logged in needs one to confirm who they are.
     */
    #[Test]
    public function it_takes_three_requests_of_a_logged_in_member_for_their_own_address_when_others_used_up_its_limit(): void
    {
        $client = self::client();
        self::actingAs($client);
        for ($request = 1; $request <= 6; ++$request) {
            self::requestCodeAsStranger($client, 'ingelogd@example.org', ip: \sprintf('192.0.2.%d', $request));
        }

        $statuses = [];
        for ($request = 1; $request <= 4; ++$request) {
            self::requestCode($client, 'Ingelogd@example.org');
            $statuses[] = $client->getResponse()->getStatusCode();
        }

        $this->assertSame([202, 202, 202, 429], $statuses);
    }

    #[Test]
    public function it_counts_a_request_of_a_logged_in_member_for_the_address_of_another_like_any_other(): void
    {
        $client = self::client();
        self::actingAs($client);
        for ($request = 1; $request <= 3; ++$request) {
            self::requestCode($client, 'jan@example.org');
        }

        self::requestCode($client, 'jan@example.org');

        self::assertResponseStatusCodeSame(429);
        self::requestCode($client, 'ingelogd@example.org');
        self::assertResponseStatusCodeSame(202);
    }

    /**
     * The requests of a member's own are for the member at the screen, who confirms who they are.
     */
    #[Test]
    public function it_counts_a_request_with_an_api_token_like_one_of_nobody_logged_in(): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        self::service(InMemoryApiTokenRepository::class)->add(ApiToken::issue(
            $member->id(),
            new TokenTerms('Script', [TokenScope::Read], new DateTimeImmutable('2027-11-01T00:00:00+00:00')),
            self::SECRET,
            new DateTimeImmutable('2026-11-01T10:00:00+00:00'),
        ));

        $withToken = [];
        for ($request = 1; $request <= 4; ++$request) {
            $client->jsonRequest('POST', '/api/v1/auth/login-code', ['email' => 'ingelogd@example.org'], ['HTTP_AUTHORIZATION' => 'Bearer ' . self::SECRET]);
            $withToken[] = $client->getResponse()->getStatusCode();
        }
        self::requestCode($client, 'ingelogd@example.org');

        $this->assertSame([403, 403, 403, 429], $withToken);
        self::assertResponseStatusCodeSame(202);
    }

    /**
     * The address in a form body would escape the count per address, which reads JSON.
     */
    #[Test]
    public function it_refuses_a_request_that_is_not_json(): void
    {
        $client = self::client();
        MemberFixture::stored(self::service(InMemoryMemberRepository::class), 'jan@example.org', 'Jan Bakker', 'Jan B.');

        $client->request('POST', '/api/v1/auth/login-code', ['email' => 'jan@example.org']);

        self::assertResponseStatusCodeSame(415);
        $this->assertSame([], self::service(RecordingNotifier::class)->sent);
    }

    /**
     * Every request of a test shares one kernel, so the counted requests carry over.
     */
    private static function client(): KernelBrowser
    {
        $client = self::createClient();
        $client->disableReboot();

        return $client;
    }

    private static function requestCode(KernelBrowser $client, string $email, string $ip = '127.0.0.1'): void
    {
        $client->jsonRequest('POST', '/api/v1/auth/login-code', ['email' => $email], ['REMOTE_ADDR' => $ip]);
    }

    /**
     * Without the session of the client, which stays logged in.
     */
    private static function requestCodeAsStranger(KernelBrowser $client, string $email, string $ip): void
    {
        $session = $client->getCookieJar()->all();
        $client->getCookieJar()->clear();
        self::requestCode($client, $email, $ip);
        self::assertResponseStatusCodeSame(202);
        $client->getCookieJar()->clear();
        foreach ($session as $cookie) {
            $client->getCookieJar()->set($cookie);
        }
    }
}
