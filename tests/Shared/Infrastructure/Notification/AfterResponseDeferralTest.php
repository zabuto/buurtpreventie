<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Notification;

use App\Shared\Domain\Actor;
use App\Shared\Domain\Channel;
use App\Shared\Domain\Role;
use App\Shared\Infrastructure\Notification\AfterResponse;
use App\Shared\Infrastructure\Notification\AfterResponseDeferral;
use App\Shared\Infrastructure\Security\MemberUser;
use App\Shared\Infrastructure\Security\RunAs;
use App\Shared\Infrastructure\Security\TokenExecutionContext;
use App\Shared\Infrastructure\Security\TokenRecentAuthentication;
use App\Tests\Support\RecordingLogger;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Uid\Uuid;

final class AfterResponseDeferralTest extends TestCase
{
    private RequestStack $requests;
    private TokenStorage $tokenStorage;
    private TokenExecutionContext $context;
    private AfterResponse $afterResponse;
    private RecordingLogger $logger;
    private MockClock $clock;

    #[Override]
    protected function setUp(): void
    {
        $this->requests = new RequestStack([Request::create('/api/v1/auth/login-code', 'POST')]);
        $this->tokenStorage = new TokenStorage();
        $this->context = new TokenExecutionContext($this->tokenStorage, $this->requests);
        $this->afterResponse = new AfterResponse($this->requests);
        $this->logger = new RecordingLogger();
        $this->clock = new MockClock('2026-11-16T10:00:00+00:00');
    }

    #[Test]
    public function it_runs_the_work_only_once_the_request_has_ended(): void
    {
        $runs = 0;
        $this->deferral()->defer('count', static function () use (&$runs): void {
            ++$runs;
        });
        $before = $runs;

        $this->endRequest();

        $this->assertSame([0, 1], [$before, $runs]);
    }

    #[Test]
    public function it_runs_the_work_of_a_visitor_on_the_web_channel_without_an_actor(): void
    {
        $seen = [];
        $this->deferral()->defer('look', function () use (&$seen): void {
            $seen = [$this->context->actor(), $this->context->channel()];
        });

        $this->endRequest();

        $this->assertSame([null, Channel::Web], $seen);
    }

    /**
     * A session of "stay logged in" is no recent login, and the work must not turn it into one.
     */
    #[Test]
    public function it_runs_the_work_of_a_member_as_that_member_without_a_recent_login(): void
    {
        $memberId = Uuid::fromString('0193a3c0-0000-7000-8000-000000000002');
        $token = new UsernamePasswordToken(new MemberUser($memberId, [Role::Walker]), 'browser');
        $token->setAttribute(TokenExecutionContext::CHANNEL, Channel::Web);
        $this->tokenStorage->setToken($token);
        $seen = [];
        $this->deferral()->defer('look', function () use (&$seen): void {
            $seen = [
                $this->context->actor(),
                $this->context->channel(),
                new TokenRecentAuthentication($this->tokenStorage, $this->clock)->isRecent(),
            ];
        });
        $this->tokenStorage->setToken(null);

        $this->endRequest();

        $this->assertEquals([new Actor($memberId, [Role::Walker]), Channel::Web, false], $seen);
        $this->assertNull($this->tokenStorage->getToken());
    }

    #[Test]
    public function it_logs_work_that_fails_and_still_runs_what_waits_behind_it(): void
    {
        $failure = new RuntimeException('No connection to jan@example.org.', 7);
        $runs = 0;
        $deferral = $this->deferral();
        $deferral->defer('account.login_failed', static fn(): never => throw $failure);
        $deferral->defer('count', static function () use (&$runs): void {
            ++$runs;
        });

        $this->endRequest();

        $this->assertSame(1, $runs);
        $this->assertSame(
            [\sprintf(
                '[error] Deferred task account.login_failed failed: RuntimeException (code 7) at AfterResponseDeferralTest.php line %d',
                $failure->getLine(),
            )],
            $this->logger->lines(),
        );
        $this->assertSame($failure, $this->logger->records[0]['context']['exception'] ?? null);
    }

    private function deferral(): AfterResponseDeferral
    {
        return new AfterResponseDeferral(
            $this->afterResponse,
            $this->context,
            $this->tokenStorage,
            new RunAs($this->tokenStorage, $this->clock),
            $this->logger,
        );
    }

    /**
     * As the kernel does: the request leaves the stack before the work after the response starts.
     */
    private function endRequest(): void
    {
        $this->requests->pop();
        $this->afterResponse->finish();
    }
}
