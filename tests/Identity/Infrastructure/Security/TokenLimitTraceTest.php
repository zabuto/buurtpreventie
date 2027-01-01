<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Security;

use App\Identity\Domain\ApiToken;
use App\Identity\Infrastructure\Security\TokenLimitTrace;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Notification;
use App\Tests\Identity\Fake\ApiTokenFixture;
use App\Tests\Identity\Fake\InMemoryApiTokenRepository;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use App\Tests\Shared\Fake\RecordingNotifier;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Lock\Exception\LockConflictedException;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\PersistingStoreInterface;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\Uid\Uuid;

/**
 * A stolen token shows up the first time on a day that it reaches the daily limit: once in the audit log and once in the
 * mailbox of its member. Every later refusal that day leaves no trace, so a client in a loop sends no flood of mails.
 */
final class TokenLimitTraceTest extends TestCase
{
    private InMemoryApiTokenRepository $tokens;

    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;

    private RecordingNotifier $notifier;

    private MockClock $clock;

    private ArrayAdapter $traced;

    private TokenLimitTrace $trace;

    protected function setUp(): void
    {
        $this->tokens = new InMemoryApiTokenRepository();
        $this->transaction = new ImmediateTransaction();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->notifier = new RecordingNotifier();
        $this->clock = new MockClock('2026-11-16T10:00:00+00:00');
        $this->traced = new ArrayAdapter();
        $this->trace = $this->trace(new InMemoryStore());
    }

    #[Test]
    public function it_records_and_mails_the_first_time_a_token_reaches_the_daily_limit(): void
    {
        $token = $this->token();

        $this->trace->dailyLimitReached($token->id()->toRfc4122());

        $this->assertEquals(
            [new AuditedAction('api_token.limit_reached', 'api_token', $token->id(), ['name' => ['old' => null, 'new' => 'Script']])],
            $this->auditTrail->recorded,
        );
        $this->assertEquals(
            [new Notification($token->memberId(), 'account.token_limit_reached', ['tokenName' => 'Script', 'reachedAt' => '2026-11-16T10:00:00+00:00'])],
            $this->notifier->sent,
        );
    }

    #[Test]
    public function it_leaves_no_trace_of_a_later_refusal_on_the_same_local_day(): void
    {
        $token = $this->token();
        $this->trace->dailyLimitReached($token->id()->toRfc4122());
        $this->clock->modify('2026-11-16T22:59:59+00:00');

        $this->trace->dailyLimitReached($token->id()->toRfc4122());

        $this->assertSame([1, 1], [\count($this->auditTrail->recorded), \count($this->notifier->sent)]);
    }

    /**
     * 23:00 UTC in November is midnight on the local clock (Europe/Amsterdam).
     */
    #[Test]
    public function it_traces_the_token_again_on_the_next_local_day(): void
    {
        $token = $this->token();
        $this->trace->dailyLimitReached($token->id()->toRfc4122());
        $this->clock->modify('2026-11-16T23:00:00+00:00');

        $this->trace->dailyLimitReached($token->id()->toRfc4122());

        $this->assertSame([2, 2], [\count($this->auditTrail->recorded), \count($this->notifier->sent)]);
    }

    #[Test]
    public function it_traces_each_token_apart_on_the_same_day(): void
    {
        $this->trace->dailyLimitReached($this->token()->id()->toRfc4122());

        $this->trace->dailyLimitReached($this->token()->id()->toRfc4122());

        $this->assertSame([2, 2], [\count($this->auditTrail->recorded), \count($this->notifier->sent)]);
    }

    /**
     * The other request is leaving the trace, so this one has nothing to add and nothing to wait for.
     */
    #[Test]
    public function it_leaves_no_trace_while_another_request_leaves_one(): void
    {
        $tokenId = $this->token()->id()->toRfc4122();
        $store = $this->createStub(PersistingStoreInterface::class);
        $store->method('save')->willThrowException(new LockConflictedException());

        $this->trace($store)->dailyLimitReached($tokenId);

        $this->assertSame([[], []], [$this->auditTrail->recorded, $this->notifier->sent]);
    }

    /**
     * The other request has left its trace by the time this one gets the lock.
     */
    #[Test]
    public function it_leaves_no_second_trace_when_another_request_left_one_just_before_the_lock(): void
    {
        $tokenId = $this->token()->id()->toRfc4122();
        $store = $this->createMock(PersistingStoreInterface::class);
        $store
            ->expects($this->once())
            ->method('save')
            ->willReturnCallback(fn() => $this->trace->dailyLimitReached($tokenId))
        ;

        $this->trace($store)->dailyLimitReached($tokenId);

        $this->assertSame([1, 1], [\count($this->auditTrail->recorded), \count($this->notifier->sent)]);
    }

    private function trace(PersistingStoreInterface $locks): TokenLimitTrace
    {
        return new TokenLimitTrace(
            $this->tokens,
            $this->auditTrail,
            $this->notifier,
            $this->transaction,
            $this->clock,
            $this->traced,
            new LockFactory($locks),
        );
    }

    private function token(): ApiToken
    {
        return ApiTokenFixture::stored($this->tokens, Uuid::v7());
    }
}
