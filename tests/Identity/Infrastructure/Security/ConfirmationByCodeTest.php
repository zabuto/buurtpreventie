<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Security;

use App\Identity\Domain\LoginChallenge;
use App\Membership\Domain\Member;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditKind;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Clock\MockClock;

/**
 * A session that is not recent proves the member with a code from the mail before a sensitive action, which also works
 * for a member without a password.
 */
#[Group('functional')]
final class ConfirmationByCodeTest extends PasswordLoginTestCase
{
    private const string NEXT_CHALLENGE = 'fedcba9876543210fedcba9876543210';

    #[Test]
    public function it_makes_the_session_of_a_member_without_a_password_recent_with_the_code_from_the_mail(): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        self::challenge($member);
        $this->assertFalse(self::probe($client)['recent'] ?? null);

        self::confirmWithCode($client, self::CHALLENGE, '48291375');

        self::assertResponseStatusCodeSame(204);
        $this->assertSame(['memberId' => $member->id()->toRfc4122(), 'roles' => ['walker'], 'channel' => 'web', 'recent' => true], self::probe($client));
        $this->assertSame([], self::service(RecordingAuditTrail::class)->recorded);
    }

    #[Test]
    public function it_refuses_a_wrong_code_with_the_attempts_left_and_keeps_the_session_as_it_was(): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        self::challenge($member);

        self::confirmWithCode($client, self::CHALLENGE, '48291376', ip: '192.0.2.57');

        self::assertResponseStatusCodeSame(401);
        $this->assertSame(
            ['type' => 'urn:buurtpreventie:problem:login_code_wrong', 'title' => 'This code is not correct.', 'status' => 401, 'attemptsLeft' => 4],
            self::json($client),
        );
        $this->assertEquals(
            [new AuditedAction(
                'account.login_failed',
                'member',
                $member->id(),
                [
                    'ip' => ['old' => null, 'new' => '192.0.2.0'],
                    'method' => ['old' => null, 'new' => 'code'],
                ],
                AuditKind::Login,
            )],
            self::service(RecordingAuditTrail::class)->recorded,
        );
        $this->assertSame([$member->id()->toRfc4122(), false], [self::probe($client)['memberId'] ?? null, self::probe($client)['recent'] ?? null]);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function codes(): iterable
    {
        yield 'the right code' => ['48291375', 204];
        yield 'a wrong code' => ['48291376', 401];
    }

    #[DataProvider('codes')]
    #[Test]
    public function it_keeps_the_member_logged_in_after_the_browser_closes_whatever_the_code(string $code, int $status): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::challenge(self::memberWithPassword());
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);
        $cookie = self::rememberMeCookie($client)?->getValue();

        self::confirmWithCode($client, self::CHALLENGE, $code);

        self::assertResponseStatusCodeSame($status);
        $this->assertNotNull($cookie);
        $this->assertSame($cookie, self::rememberMeCookie($client)?->getValue());
    }

    /**
     * The screen offers a new code once the attempts are used up, so the attempts on one code may not block the next.
     */
    #[Test]
    public function it_takes_a_new_code_right_after_five_wrong_attempts_on_the_one_before(): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        self::challenge($member);
        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            self::confirmWithCode($client, self::CHALLENGE, '00000000');
        }
        $this->assertSame(0, self::json($client)['attemptsLeft'] ?? null);
        self::challenge($member, self::NEXT_CHALLENGE);

        self::confirmWithCode($client, self::NEXT_CHALLENGE, '48291375');

        self::assertResponseStatusCodeSame(204);
    }

    /**
     * @return iterable<string, array{callable(KernelBrowser, Member): string}>
     */
    public static function codesThatDoNotConfirm(): iterable
    {
        yield 'a code that expired' => [static function (KernelBrowser $client, Member $member): string {
            self::challenge($member);
            self::service(MockClock::class)->modify('+60 minutes');

            return self::CHALLENGE;
        }];
        yield 'a code that was used' => [static function (KernelBrowser $client, Member $member): string {
            self::challenge($member);
            self::confirmWithCode($client, self::CHALLENGE, '48291375');
            self::service(MockClock::class)->modify('+16 minutes');

            return self::CHALLENGE;
        }];
        yield 'the code of another member' => [static function (): string {
            self::challenge(self::memberWithPassword());

            return self::CHALLENGE;
        }];
        yield 'a code for an address without a member' => [static function (): string {
            self::challenge(null);

            return self::CHALLENGE;
        }];
        yield 'an unknown challenge' => [static fn(): string => self::NEXT_CHALLENGE];
        yield 'a challenge in another format' => [static fn(): string => '../' . self::CHALLENGE];
        yield 'an empty challenge' => [static fn(): string => ''];
    }

    /**
     * One answer for all of them, so a member cannot tell whether an address belongs to another member.
     *
     * @param callable(KernelBrowser, Member): string $arrange
     */
    #[DataProvider('codesThatDoNotConfirm')]
    #[Test]
    public function it_refuses_a_code_that_is_not_an_open_one_of_the_member_of_the_session(callable $arrange): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        $challengeId = $arrange($client, $member);

        self::confirmWithCode($client, $challengeId, '48291375');

        self::assertResponseStatusCodeSame(401);
        $this->assertSame(
            ['type' => 'urn:buurtpreventie:problem:login_code_ended', 'title' => 'This code no longer works. Ask for a new code.', 'status' => 401],
            self::json($client),
        );
        $this->assertSame([$member->id()->toRfc4122(), false], [self::probe($client)['memberId'] ?? null, self::probe($client)['recent'] ?? null]);
    }

    #[Test]
    public function it_leaves_the_code_of_another_member_unused_and_blames_nobody_else_for_the_attempt(): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        $challenge = self::challenge(self::memberWithPassword());

        self::confirmWithCode($client, self::CHALLENGE, '48291375');

        $this->assertTrue($challenge->isOpenAt(self::service(MockClock::class)->now()));
        $this->assertSame(LoginChallenge::MAXIMUM_ATTEMPTS, $challenge->attemptsLeft());
        $this->assertEquals([$member->id()], \array_column(self::service(RecordingAuditTrail::class)->recorded, 'subjectId'));
    }

    /**
     * The code decides as soon as the body holds one, so a password beside it is no second guess.
     */
    #[Test]
    public function it_judges_a_body_with_a_code_and_a_password_by_the_code(): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        self::withPassword($member);
        self::challenge($member);

        $client->jsonRequest('POST', '/api/v1/auth/confirm', ['challengeId' => self::CHALLENGE, 'code' => '48291376', 'password' => self::PASSWORD]);

        self::assertResponseStatusCodeSame(401);
        $this->assertSame('urn:buurtpreventie:problem:login_code_wrong', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_refuses_a_code_without_a_session_and_leaves_it_unused(): void
    {
        $client = self::client();
        $challenge = self::challenge(self::memberWithPassword());

        self::confirmWithCode($client, self::CHALLENGE, '48291375');

        self::assertResponseStatusCodeSame(401);
        $this->assertSame('urn:buurtpreventie:problem:unauthorized', self::json($client)['type'] ?? null);
        $this->assertTrue($challenge->isOpenAt(self::service(MockClock::class)->now()));
    }

    private static function confirmWithCode(KernelBrowser $client, string $challengeId, string $code, string $ip = '127.0.0.1'): void
    {
        $client->jsonRequest('POST', '/api/v1/auth/confirm', ['challengeId' => $challengeId, 'code' => $code], ['REMOTE_ADDR' => $ip]);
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
