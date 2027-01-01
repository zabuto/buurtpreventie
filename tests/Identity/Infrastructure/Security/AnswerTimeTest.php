<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Security;

use App\Identity\Domain\LoginChallenge;
use App\Tests\Identity\Fake\InMemoryLoginChallengeRepository;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use App\Tests\Shared\Fake\RecordingNotifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\TerminableInterface;

/**
 * What the app does only for the address of a member waits until the answer has left, so the time of an answer does
 * not tell whether an address belongs to one. The kernel runs without a client here, as a client finishes the request
 * before a test can look.
 */
#[Group('functional')]
final class AnswerTimeTest extends PasswordLoginTestCase
{
    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function failedLogins(): iterable
    {
        // @mago-expect lint:no-literal-password - a made-up password that no account has
        yield 'a wrong password' => ['/api/v1/auth/login', ['email' => 'jan@example.org', 'password' => 'lantaarn-paal-43']];
        yield 'a wrong code' => ['/api/v1/auth/login-code/verify', ['challengeId' => self::CHALLENGE, 'code' => '00000000']];
    }

    /**
     * @param array<string, string> $body
     */
    #[DataProvider('failedLogins')]
    #[Test]
    public function it_records_a_failed_login_once_the_answer_has_left(string $path, array $body): void
    {
        self::client();
        self::challenge(self::memberWithPassword());

        $finish = self::answer($path, $body, 401);
        $recordedBefore = self::recordedActions();
        $finish();

        $this->assertSame([[], ['account.login_failed']], [$recordedBefore, self::recordedActions()]);
    }

    #[Test]
    public function it_gives_a_login_code_to_the_member_records_and_mails_it_once_the_answer_has_left(): void
    {
        self::client();
        self::memberWithPassword();

        $finish = self::answer('/api/v1/auth/login-code', ['email' => 'jan@example.org'], 202);
        $before = self::traces();
        $finish();

        $this->assertSame([[[false], [], 0], [[true], ['account.login_code_requested'], 1]], [$before, self::traces()]);
    }

    /**
     * @param array<string, string> $body
     *
     * @return callable(): void finishes the request, as the server does after it sent the answer
     */
    private static function answer(string $path, array $body, int $status): callable
    {
        $kernel = self::$kernel;
        self::assertInstanceOf(TerminableInterface::class, $kernel);
        $request = Request::create(
            $path,
            'POST',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_SEC_FETCH_SITE' => 'same-origin',
            ],
            content: \json_encode($body, \JSON_THROW_ON_ERROR),
        );

        $response = $kernel->handle($request);
        self::assertSame($status, $response->getStatusCode());

        return static fn() => $kernel->terminate($request, $response);
    }

    /**
     * @return array{list<bool>, list<string>, int} whether each code is of a member, the recorded actions and the number of mails
     */
    private static function traces(): array
    {
        return [
            \array_map(
                static fn(LoginChallenge $challenge): bool => null !== $challenge->memberId(),
                self::service(InMemoryLoginChallengeRepository::class)->all(),
            ),
            self::recordedActions(),
            \count(self::service(RecordingNotifier::class)->sent),
        ];
    }

    /**
     * @return list<string>
     */
    private static function recordedActions(): array
    {
        return \array_column(self::service(RecordingAuditTrail::class)->recorded, 'action');
    }
}
