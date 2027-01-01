<?php

declare(strict_types=1);

namespace App\Tests\Audit\Infrastructure;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\AuditEntry;
use App\Audit\Domain\ChainVerifier;
use App\Audit\Infrastructure\ChainedAuditTrail;
use App\Audit\Infrastructure\HmacChainHasher;
use App\Shared\Domain\Actor;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditKind;
use App\Shared\Domain\Channel;
use App\Shared\Domain\Role;
use App\Tests\Audit\Fake\RecordingAuditEntryRepository;
use App\Tests\Shared\Fake\FixedExecutionContext;
use App\Tests\Shared\Fake\FixedMemberNames;
use App\Tests\Shared\Fake\ImmediateTransaction;
use DateTimeImmutable;
use DomainException;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

final class ChainedAuditTrailTest extends TestCase
{
    private const string NOW = '2026-11-15T12:00:00+00:00';

    private RecordingAuditEntryRepository $entries;
    private ImmediateTransaction $transaction;
    private HmacChainHasher $hasher;

    #[Override]
    protected function setUp(): void
    {
        $this->entries = new RecordingAuditEntryRepository();
        $this->transaction = new ImmediateTransaction();
        $this->hasher = new HmacChainHasher('audit-key');
    }

    #[Test]
    public function it_records_the_action_with_the_time_the_actor_by_name_and_the_channel(): void
    {
        $anna = Uuid::v7();
        $round = Uuid::v7();
        $trail = $this->trail(new Actor($anna, [Role::Walker]), Channel::Api, [$anna->toRfc4122() => 'Anna H.']);

        $this->transaction->run(static fn() => $trail->record(
            new AuditedAction('round.changed', 'round', $round, ['startsAt' => ['old' => '22:00', 'new' => '23:00']]),
        ));

        [$entry] = $this->entries->all();
        $this->assertEquals(
            [new DateTimeImmutable(self::NOW), $anna, 'Anna H.', 'round.changed', $round, 'api', ['startsAt' => ['old' => '22:00', 'new' => '23:00']]],
            [$entry->occurredAt(), $entry->actorId(), $entry->actorName(), $entry->action(), $entry->subjectId(), $entry->channel(), $entry->changes()],
        );
    }

    #[Test]
    public function it_records_the_system_as_actor_when_no_member_acts(): void
    {
        $trail = $this->trail(null, Channel::Cron);

        $this->transaction->run(static fn() => $trail->record(new AuditedAction('participation.reminded', 'round', Uuid::v7())));

        [$entry] = $this->entries->all();
        $this->assertSame([true, null], [$entry->isBySystem(), $entry->actorName()]);
    }

    /**
     * The head is locked as the last step: a transaction that held it while it waited for the lock on a round could
     * deadlock with one that holds the round and waits for the head.
     */
    #[Test]
    public function it_links_the_entry_only_as_the_last_step_of_the_transaction(): void
    {
        $trail = $this->trail(null, Channel::Console);
        $seen = [];

        $this->transaction->run(function () use ($trail, &$seen): void {
            $trail->record(new AuditedAction('round.created', 'round', Uuid::v7()));
            $seen[] = \count($this->entries->all());
        });
        $seen[] = \count($this->entries->all());

        $this->assertSame([0, 1], $seen);
    }

    #[Test]
    public function it_links_each_entry_after_the_head_so_the_chain_holds(): void
    {
        $trail = $this->trail(null, Channel::Console);

        $this->transaction->run(static function () use ($trail): void {
            $trail->record(new AuditedAction('round.created', 'round', Uuid::v7()));
            $trail->record(new AuditedAction('participation.signed_up', 'round', Uuid::v7()));
        });
        $this->transaction->run(static fn() => $trail->record(new AuditedAction('round.deleted', 'round', Uuid::v7())));

        $verifier = new ChainVerifier($this->hasher, AuditChain::Actions);
        \array_map($verifier->add(...), $this->entries->all());
        $report = $verifier->finish($this->entries->head(AuditChain::Actions));
        $this->assertSame(
            [[1, 2, 3], null],
            [\array_map(static fn(AuditEntry $entry): ?int => $entry->chainPosition(), $this->entries->all()), $report->break],
        );
    }

    #[Test]
    public function it_links_a_login_in_the_chain_of_logins_and_any_other_action_in_the_chain_of_actions(): void
    {
        $trail = $this->trail(null, Channel::Web);

        $this->transaction->run(static function () use ($trail): void {
            $trail->record(new AuditedAction('round.created', 'round', Uuid::v7()));
            $trail->record(new AuditedAction('account.logged_in', 'member', Uuid::v7(), kind: AuditKind::Login));
            $trail->record(new AuditedAction('round.deleted', 'round', Uuid::v7()));
        });

        $this->assertSame(
            [['actions', 1], ['logins', 1], ['actions', 2]],
            \array_map(static fn(AuditEntry $entry): array => [$entry->chain(), $entry->chainPosition()], $this->entries->all()),
        );
        $this->assertTrue($this->entries->all()[1]->linksTo(AuditChain::Logins->start(), $this->hasher));
    }

    #[Test]
    public function it_leaves_no_entry_and_no_position_taken_when_the_transaction_fails(): void
    {
        $trail = $this->trail(null, Channel::Console);
        $refusal = new DomainException('The round is full.');

        $caught = null;
        try {
            $this->transaction->run(static function () use ($trail, $refusal): never {
                $trail->record(new AuditedAction('participation.signed_up', 'round', Uuid::v7()));

                throw $refusal;
            });
        } catch (DomainException $exception) {
            $caught = $exception;
        }

        $this->assertSame([$refusal, [], 0], [$caught, $this->entries->all(), $this->entries->head(AuditChain::Actions)->position]);
    }

    /**
     * The erasure commits between the moment the entry is recorded and the moment it joins the chain.
     */
    #[DataProvider('entriesOfAnErasedMember')]
    #[Test]
    public function it_stores_nothing_that_names_a_member_the_log_has_erased(string $actor, string $subjectType, ?string $name, bool $keepsChanges): void
    {
        $ids = ['Anna H.' => Uuid::v7(), 'Admin A.' => Uuid::v7()];
        $trail = $this->trail(new Actor($ids[$actor], [Role::Walker]), Channel::Web, [$ids[$actor]->toRfc4122() => $actor]);

        $this->transaction->run(function () use ($trail, $subjectType, $ids): void {
            $trail->record(new AuditedAction('made.up', $subjectType, 'member' === $subjectType ? $ids['Anna H.'] : Uuid::v7(), [
                'name' => ['old' => null, 'new' => 'Script'],
            ]));
            $this->entries->add(AuditEntry::of(
                new AuditedAction('audit.actor_name_erased', 'member', $ids['Anna H.']),
                null,
                null,
                Channel::Web,
                new DateTimeImmutable(self::NOW),
            ));
        });

        $entry = $this->entries->all()[1] ?? null;
        $this->assertSame(
            [$name, $keepsChanges, true],
            [$entry?->actorName(), [] !== $entry?->changes(), $entry?->linksTo(AuditChain::Actions->start(), $this->hasher)],
        );
    }

    /**
     * @return iterable<string, array{string, string, string|null, bool}> who acted on what, the name and whether the changes stay
     */
    public static function entriesOfAnErasedMember(): iterable
    {
        yield 'by them about a round' => ['Anna H.', 'round', null, true];
        yield 'by them about themselves' => ['Anna H.', 'member', null, false];
        yield 'by them about their token' => ['Anna H.', 'api_token', null, false];
        yield 'by someone else about them' => ['Admin A.', 'member', 'Admin A.', false];
        yield 'by someone else about a token' => ['Admin A.', 'api_token', 'Admin A.', true];
    }

    /**
     * An entry outside a transaction would take the head without a lock that lasts until the commit.
     */
    #[Test]
    public function it_refuses_to_record_outside_a_transaction(): void
    {
        $trail = $this->trail(null, Channel::Console);

        $this->expectException(LogicException::class);

        $trail->record(new AuditedAction('round.created', 'round', Uuid::v7()));
    }

    /**
     * @param array<string, string> $names
     */
    private function trail(?Actor $actor, Channel $channel, array $names = []): ChainedAuditTrail
    {
        return new ChainedAuditTrail(
            $this->entries,
            $this->transaction,
            $this->hasher,
            new MockClock(self::NOW),
            new FixedExecutionContext($actor, $channel),
            new FixedMemberNames($names),
        );
    }
}
