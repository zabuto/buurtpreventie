<?php

declare(strict_types=1);

namespace App\Tests\Audit\Infrastructure\Persistence;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\AuditEntry;
use App\Audit\Domain\ChainLink;
use App\Audit\Domain\EntryCursor;
use App\Audit\Infrastructure\HmacChainHasher;
use App\Audit\Infrastructure\Persistence\DoctrineAuditEntryRepository;
use App\Audit\Infrastructure\Persistence\DoctrineChainHeads;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditKind;
use App\Shared\Domain\Channel;
use App\Tests\Database\TestDatabase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

#[Group('database')]
final class DoctrineAuditEntryRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    #[Override]
    protected function setUp(): void
    {
        TestDatabase::require();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
        // The head is locked only inside a transaction, which the test bundle keeps out of sight of the ORM.
        $this->entityManager->getConnection()->beginTransaction();
    }

    #[Test]
    public function it_erases_the_name_of_the_member_from_every_entry_of_that_member_only(): void
    {
        $jan = Uuid::v7();
        $piet = Uuid::v7();
        $first = $this->stored($jan, 'Jan B.');
        $second = $this->stored($jan, 'Jan B.');
        $other = $this->stored($piet, 'Piet J.');
        $this->entityManager->flush();

        $this->repository()->eraseActorName($jan);

        $this->entityManager->clear();
        $this->assertSame([[null, $jan->toRfc4122()], [null, $jan->toRfc4122()], ['Piet J.', $piet->toRfc4122()]], \array_map(
            fn(AuditEntry $entry): array => [
                $this->reread($entry)->actorName(),
                $this->reread($entry)->actorId()?->toRfc4122(),
            ],
            [$first, $second, $other],
        ));
    }

    #[Test]
    public function it_knows_which_member_it_erased(): void
    {
        $jan = Uuid::v7();
        $piet = Uuid::v7();
        $this->storedAbout('member', $piet, '2026-11-14T12:00:00+00:00');
        $this->linked(AuditEntry::of(
            new AuditedAction('audit.actor_name_erased', 'member', $jan),
            $piet,
            'Piet J.',
            Channel::Web,
            new DateTimeImmutable('2026-11-15T12:00:00+00:00'),
        ));
        $this->entityManager->flush();
        $entries = $this->repository();

        $this->assertSame([true, false], [$entries->isErased($jan), $entries->isErased($piet)]);
    }

    #[Test]
    public function it_finds_the_entries_of_one_actor_newest_first_a_page_at_a_time(): void
    {
        $jan = Uuid::v7();
        $oldest = $this->stored($jan, 'Jan B.', '2026-11-13T12:00:00+00:00');
        $middle = $this->stored($jan, 'Jan B.', '2026-11-14T12:00:00+00:00');
        $newest = $this->stored($jan, 'Jan B.', '2026-11-15T12:00:00+00:00');
        $this->stored(Uuid::v7(), 'Piet J.', '2026-11-14T13:00:00+00:00');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $found = $this->repository()->byActor(
            $jan,
            EntryCursor::of($newest),
            limit: 5,
        );

        $this->assertSame(
            [$middle->id()->toRfc4122(), $oldest->id()->toRfc4122()],
            \array_map(static fn(AuditEntry $entry): string => $entry->id()->toRfc4122(), $found),
        );
    }

    /**
     * The export of own data reads up to 10,000 entries: an entry the entity manager keeps stays in memory until the
     * request ends.
     */
    #[Test]
    public function it_leaves_the_entries_of_an_actor_out_of_the_entity_manager(): void
    {
        $jan = Uuid::v7();
        $this->stored($jan, 'Jan B.', '2026-11-13T12:00:00+00:00');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $found = $this->repository()->byActor($jan, null, limit: 5);

        $this->assertSame([false], \array_map($this->entityManager->contains(...), $found));
    }

    /**
     * The database stores whole seconds, so the id decides between two entries of one second.
     */
    #[Test]
    public function it_continues_between_two_entries_of_the_same_second(): void
    {
        $jan = Uuid::v7();
        $older = $this->stored($jan, 'Jan B.', '2026-11-14T12:00:00+00:00');
        $newer = $this->stored($jan, 'Jan B.', '2026-11-14T12:00:00+00:00');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $found = $this->repository()->byActor(
            $jan,
            EntryCursor::of($newer),
            limit: 5,
        );

        $this->assertSame(
            [$older->id()->toRfc4122()],
            \array_map(static fn(AuditEntry $entry): string => $entry->id()->toRfc4122(), $found),
        );
    }

    #[Test]
    public function it_leaves_the_entries_about_one_type_of_subject_out_before_it_counts_a_page(): void
    {
        $jan = Uuid::v7();
        $older = $this->stored($jan, 'Jan B.', '2026-11-13T12:00:00+00:00');
        $newer = $this->stored($jan, 'Jan B.', '2026-11-14T12:00:00+00:00');
        $this->linked($this->entry('api_token.created', 'api_token', Uuid::v7(), actorId: $jan));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $found = $this->repository()->byActor(
            $jan,
            null,
            limit: 2,
            exceptSubjectType: 'api_token',
        );

        $this->assertSame(
            [$newer->id()->toRfc4122(), $older->id()->toRfc4122()],
            \array_map(static fn(AuditEntry $entry): string => $entry->id()->toRfc4122(), $found),
        );
    }

    #[Test]
    public function it_finds_the_entries_about_one_subject_oldest_first(): void
    {
        $round = Uuid::v7();
        $later = $this->storedAbout('round', $round, '2026-11-15T12:00:00+00:00');
        $earlier = $this->storedAbout('round', $round, '2026-11-14T12:00:00+00:00');
        $this->storedAbout('member', $round, '2026-11-14T13:00:00+00:00');
        $this->storedAbout('round', Uuid::v7(), '2026-11-14T13:00:00+00:00');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $found = $this->repository()->bySubject('round', $round);

        $this->assertSame(
            [$earlier->id()->toRfc4122(), $later->id()->toRfc4122()],
            \array_map(static fn(AuditEntry $entry): string => $entry->id()->toRfc4122(), $found),
        );
    }

    #[Test]
    public function it_erases_the_changes_of_every_entry_about_the_member_only(): void
    {
        $anna = Uuid::v7();
        $aboutAnna = $this->linked($this->entry('member.added', 'member', $anna, ['displayName' => ['old' => null, 'new' => 'Anna H.']]));
        $aboutOther = $this->linked($this->entry('member.added', 'member', Uuid::v7(), ['displayName' => ['old' => null, 'new' => 'Ben K.']]));
        $this->entityManager->flush();

        $this->repository()->eraseChangesAbout($anna);

        $this->entityManager->clear();
        $this->assertSame(
            [[], ['displayName' => ['old' => null, 'new' => 'Ben K.']], true],
            [$this->reread($aboutAnna)->changes(), $this->reread($aboutOther)->changes(), $this->reread($aboutAnna)->hasErasedChanges()],
        );
    }

    /**
     * The entry of a token names it, and a member may have put a name in that.
     */
    #[Test]
    public function it_erases_the_changes_of_every_entry_about_a_token_the_member_made(): void
    {
        $named = ['name' => ['old' => null, 'new' => 'Laptop of Anna']];
        $ofAnna = $this->linked($this->entry('api_token.created', 'api_token', Uuid::v7(), $named));
        $ofOther = $this->linked($this->entry('api_token.created', 'api_token', Uuid::v7(), $named));
        $aboutRound = $this->linked($this->entry('round.created', 'round', Uuid::v7(), $named, $ofAnna->actorId()));
        $this->entityManager->flush();

        $this->repository()->eraseChangesAbout($ofAnna->actorId() ?? Uuid::v7());

        $this->entityManager->clear();
        $this->assertSame(
            [[], $named, $named, true],
            [
                $this->reread($ofAnna)->changes(),
                $this->reread($ofOther)->changes(),
                $this->reread($aboutRound)->changes(),
                $this->reread($ofAnna)->hasErasedChanges(),
            ],
        );
    }

    #[Test]
    public function it_moves_the_head_to_each_appended_entry(): void
    {
        $this->linked($this->entry('round.created', 'round', Uuid::v7()));
        $last = $this->linked($this->entry('round.changed', 'round', Uuid::v7()));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $head = $this->repository()->lockHead(AuditChain::Actions);

        $this->assertEquals($last->chainLink(), $head);
    }

    /**
     * Another process may move the head after this entity manager read it; the lock must read the committed row.
     */
    #[Test]
    public function it_locks_the_head_as_stored_rather_than_as_read_before(): void
    {
        $repository = $this->repository();
        $repository->head(AuditChain::Actions);
        $this->entityManager->getConnection()->executeStatement(
            "UPDATE audit_chain SET chain_position = 9000, chain_hash = ? WHERE name = 'actions'",
            [\str_repeat('n', 32)],
        );

        $head = $repository->lockHead(AuditChain::Actions);

        $this->assertEquals(new ChainLink(9000, \str_repeat('n', 32)), $head);
    }

    /**
     * Sample data empties every table, the head included.
     */
    #[Test]
    public function it_starts_the_chain_when_the_head_is_missing(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('DELETE FROM audit_entry');
        $connection->executeStatement('DELETE FROM audit_chain');

        $read = $this->repository()->head(AuditChain::Actions);
        $locked = $this->repository()->lockHead(AuditChain::Actions);

        $this->assertEquals(
            [AuditChain::Actions->start(), AuditChain::Actions->start(), ['actions']],
            [$read, $locked, $connection->fetchFirstColumn('SELECT name FROM audit_chain')],
        );
    }

    #[Test]
    public function it_starts_and_moves_the_chain_of_logins_apart_from_the_chain_of_actions(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('DELETE FROM audit_entry');
        $connection->executeStatement('DELETE FROM audit_chain');
        $repository = $this->repository();
        $start = $repository->lockHead(AuditChain::Logins);
        $login = AuditEntry::of(
            new AuditedAction('account.logged_in', 'member', Uuid::v7(), kind: AuditKind::Login),
            null,
            null,
            Channel::Web,
            new DateTimeImmutable('2026-11-15T12:00:00+00:00'),
        );
        $login->link($start, new HmacChainHasher('audit-key'));

        $repository->append($login);

        $this->entityManager->clear();
        $this->assertEquals(
            [AuditChain::Logins->start(), $login->chainLink(), AuditChain::Actions->start()],
            [$start, $repository->head(AuditChain::Logins), $repository->head(AuditChain::Actions)],
        );
        $this->assertSame(
            [[], [$login->id()->toRfc4122()]],
            \array_map(
                static fn(AuditChain $chain): array => \array_map(
                    static fn(AuditEntry $entry): string => $entry->id()->toRfc4122(),
                    $repository->chainAfter($chain, 0, 10),
                ),
                [AuditChain::Actions, AuditChain::Logins],
            ),
        );
    }

    #[Test]
    public function it_gives_the_entries_after_a_position_in_their_order_up_to_the_limit(): void
    {
        $from = $this->repository()->lockHead(AuditChain::Actions)->position;
        $first = $this->linked($this->entry('round.created', 'round', Uuid::v7()));
        $second = $this->linked($this->entry('round.changed', 'round', Uuid::v7()));
        $this->linked($this->entry('round.deleted', 'round', Uuid::v7()));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $found = $this->repository()->chainAfter(AuditChain::Actions, $from, 2);

        $this->assertSame(
            [$first->id()->toRfc4122(), $second->id()->toRfc4122()],
            \array_map(static fn(AuditEntry $entry): string => $entry->id()->toRfc4122(), $found),
        );
    }

    #[Test]
    public function it_gives_the_lowest_position_before_the_first_that_holds_an_entry(): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('DELETE FROM audit_entry');
        $connection->executeStatement('DELETE FROM audit_chain');
        $this->linked($this->entry('round.created', 'round', Uuid::v7()));
        $this->linked($this->entry('round.changed', 'round', Uuid::v7()));
        $this->linked($this->entry('round.deleted', 'round', Uuid::v7()));
        $this->entityManager->flush();
        $none = $this->repository()->firstBeforeStart(AuditChain::Actions);
        $connection->executeStatement('UPDATE audit_entry SET chain_position = chain_position - 3 WHERE chain_position < 3 ORDER BY chain_position');

        $lowest = $this->repository()->firstBeforeStart(AuditChain::Actions);

        $this->assertSame([null, -2], [$none, $lowest]);
    }

    private function storedAbout(string $subjectType, Uuid $subjectId, string $at): AuditEntry
    {
        return $this->linked(AuditEntry::of(
            new AuditedAction('round.changed', $subjectType, $subjectId),
            Uuid::v7(),
            'Jan B.',
            Channel::Web,
            new DateTimeImmutable($at),
        ));
    }

    private function stored(Uuid $actorId, string $actorName, string $at = '2026-11-15T12:00:00+00:00'): AuditEntry
    {
        return $this->linked(AuditEntry::of(
            new AuditedAction('round.created', 'round', Uuid::v7()),
            $actorId,
            $actorName,
            Channel::Web,
            new DateTimeImmutable($at),
        ));
    }

    private function reread(AuditEntry $entry): AuditEntry
    {
        $read = $this->entityManager->find(AuditEntry::class, $entry->id());
        $this->assertNotNull($read);

        return $read;
    }

    /**
     * @param array<string, array{old: scalar|null, new: scalar|null}> $changes
     */
    private function entry(string $action, string $subjectType, Uuid $subjectId, array $changes = [], ?Uuid $actorId = null): AuditEntry
    {
        return AuditEntry::of(
            new AuditedAction($action, $subjectType, $subjectId, $changes),
            $actorId ?? Uuid::v7(),
            'Anna H.',
            Channel::Web,
            new DateTimeImmutable('2026-11-15T12:00:00+00:00'),
        );
    }

    /**
     * Links the entry after the head and stores it, as the audit trail does at the end of a transaction.
     */
    private function linked(AuditEntry $entry): AuditEntry
    {
        $repository = $this->repository();
        $entry->link($repository->lockHead(AuditChain::Actions), new HmacChainHasher('audit-key'));
        $repository->append($entry);

        return $entry;
    }

    private function repository(): DoctrineAuditEntryRepository
    {
        return new DoctrineAuditEntryRepository($this->entityManager, new DoctrineChainHeads($this->entityManager));
    }
}
