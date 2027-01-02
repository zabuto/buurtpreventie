<?php

declare(strict_types=1);

namespace App\Patrol\Infrastructure\Persistence;

use App\Patrol\Domain\Catalogue\MeetingPoint;
use App\Patrol\Domain\Round\BuddyCall;
use App\Patrol\Domain\Round\Participation;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundComment;
use App\Patrol\Domain\Round\RoundReport;
use App\Patrol\Domain\Round\RoundRepository;
use App\Patrol\Domain\Round\WalkerRoundQuery;
use App\Patrol\Domain\Round\WalkerRoundView;
use App\Shared\Domain\NotFound;
use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\ResultSetMappingBuilder;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\TransactionRequiredException;
use Override;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineRoundRepository implements RoundRepository
{
    /**
     * The callers of a list read each round's walkers, report and meeting point; loaded only when read, the walkers
     * and the report cost two queries per round. A round has one report at most, so the join adds no rows.
     */
    private const string WITH_WHAT_A_LIST_READS = 'SELECT r, p, m, rr, o FROM %s r LEFT JOIN r.participations p LEFT JOIN r.meetingPoint m LEFT JOIN r.reports rr LEFT JOIN rr.outcome o';

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Override]
    public function get(Uuid $id): Round
    {
        return $this->entityManager->find(Round::class, $id) ?? throw NotFound::forId('round', $id);
    }

    #[Override]
    public function getMany(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        /** @var list<Round> */
        return $this->entityManager
            ->createQuery(\sprintf('SELECT r FROM %s r WHERE r.id IN (:ids)', Round::class))
            ->setParameter('ids', \array_map(static fn(Uuid $id): string => $id->toBinary(), $ids), ArrayParameterType::BINARY)
            ->getResult()
        ;
    }

    #[Override]
    public function getForUpdate(Uuid $id): Round
    {
        return $this->lockedForUpdate([$id->toBinary()])[0] ?? throw NotFound::forId('round', $id);
    }

    #[Override]
    public function between(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        /** @var list<Round> */
        return $this->entityManager
            ->createQuery(\sprintf(self::WITH_WHAT_A_LIST_READS . ' WHERE r.startsAt >= :from AND r.startsAt < :to ORDER BY r.startsAt, r.id', Round::class))
            ->setParameter('from', $from, 'utc_datetime_immutable')
            ->setParameter('to', $to, 'utc_datetime_immutable')
            ->getResult()
        ;
    }

    /**
     * A plain read picks the rounds; the locking read refreshes them in place, so one that moved to another day or is
     * gone drops out.
     */
    #[Override]
    public function betweenForUpdate(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $ids = \array_map(static fn(Round $round): string => $round->id()->toBinary(), $this->between($from, $to));

        return \array_values(\array_filter(
            $this->lockedForUpdate($ids),
            static fn(Round $round): bool => $round->startsAt() >= $from && $round->startsAt() < $to,
        ));
    }

    #[Override]
    public function upcoming(DateTimeImmutable $now): array
    {
        /** @var list<Round> */
        return $this->entityManager
            ->createQuery(\sprintf(self::WITH_WHAT_A_LIST_READS . ' WHERE r.startsAt > :now ORDER BY r.startsAt, r.id', Round::class))
            ->setParameter('now', $now, 'utc_datetime_immutable')
            ->getResult()
        ;
    }

    /**
     * A plain read picks the rounds; the locking read refreshes them in place and misses one deleted meanwhile.
     */
    #[Override]
    public function upcomingForBuddyCallForUpdate(int $mailHour, DateTimeImmutable $now): array
    {
        $rounds = $this->upcoming($now);
        $toCall = \array_values(\array_filter($rounds, static fn(Round $round): bool => BuddyCall::isNeeded($round, $mailHour, $now)));
        $locked = $this->lockedForUpdate(\array_map(static fn(Round $round): string => $round->id()->toBinary(), $toCall));

        $deleted = \array_filter($toCall, static fn(Round $round): bool => !\in_array($round, $locked, strict: true));

        return \array_values(\array_filter($rounds, static fn(Round $round): bool => !\in_array($round, $deleted, strict: true)));
    }

    #[Override]
    public function countUpcomingAt(MeetingPoint $meetingPoint, DateTimeImmutable $now): int
    {
        return (int) $this->entityManager
            ->createQuery(\sprintf('SELECT COUNT(r.id) FROM %s r WHERE r.meetingPoint = :meetingPoint AND r.startsAt > :now', Round::class))
            ->setParameter('meetingPoint', $meetingPoint->id(), 'uuid')
            ->setParameter('now', $now, 'utc_datetime_immutable')
            ->getSingleScalarResult()
        ;
    }

    #[Override]
    public function add(Round $round): void
    {
        $this->entityManager->persist($round);
    }

    /** The foreign key cascade alone would leave the comments managed, and the next flush would fail on them. */
    #[Override]
    public function remove(Round $round): void
    {
        foreach ($this->entityManager->getRepository(RoundComment::class)->findBy(['round' => $round]) as $comment) {
            $this->entityManager->remove($comment);
        }

        $this->entityManager->remove($round);
    }

    /**
     * A plain read picks the rounds, and the locking read takes each round before its walkers, the order of
     * getForUpdate(). One query that finds the member's own participation first would lock the two the other way around.
     */
    #[Override]
    public function upcomingWithWalkerForUpdate(Uuid $memberId, DateTimeImmutable $now): array
    {
        /** @var list<string> $ids in binary, as the database holds them */
        $ids = $this->entityManager
            ->createQuery(\sprintf('SELECT r.id FROM %s p JOIN p.round r WHERE p.memberId = :member AND r.startsAt > :now', Participation::class))
            ->setParameter('member', $memberId, 'uuid')
            ->setParameter('now', $now, 'utc_datetime_immutable')
            ->getSingleColumnResult()
        ;
        return \array_values(\array_filter(
            $this->lockedForUpdate($ids),
            static fn(Round $round): bool => !$round->hasStarted($now) && $round->isSignedUp($memberId),
        ));
    }

    /**
     * One locking query fetches the rounds with their walkers. The refresh hint makes it overwrite walkers the entity
     * manager loaded earlier, which a plain read may have taken from an older snapshot.
     *
     * The lock on the walkers also covers the place beside them in the index that the database reads, and the database
     * picks that index by its version and its data. In the unique one on round and member, two sign-ups at once on rounds
     * next to each other would each wait for the place the other holds, until the database ends one with an error. In the
     * one on the round alone, only the sign-up on the earlier round can wait. DQL cannot name an index, so this is SQL.
     *
     * @param list<string> $ids in binary
     *
     * @return list<Round> by start
     */
    private function lockedForUpdate(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }
        // Outside a transaction the lock would be gone at once; the ORM checks this for DQL alone.
        if (!$this->entityManager->getConnection()->isTransactionActive()) {
            throw TransactionRequiredException::transactionRequired();
        }

        $mapping = new ResultSetMappingBuilder($this->entityManager, ResultSetMappingBuilder::COLUMN_RENAMING_INCREMENT);
        $mapping->addRootEntityFromClassMetadata(Round::class, 'r');
        $mapping->addJoinedEntityFromClassMetadata(Participation::class, 'p', 'r', 'participations');

        // The builder puts what follows the alias between the table and its condition, the place of an index hint.
        $sql = $this->entityManager
            ->getConnection()
            ->createQueryBuilder()
            ->select($mapping->generateSelectClause())
            ->from('round', 'r')
            ->leftJoin('r', 'participation', 'p FORCE INDEX (IDX_AB55E24FA6005CA0)', 'p.round_id = r.id')
            ->where('r.id IN (:rounds)')
            ->orderBy('r.starts_at')
            ->addOrderBy('r.id')
            ->forUpdate()
            ->getSQL()
        ;

        /** @var list<Round> */
        return $this->entityManager
            ->createNativeQuery($sql, $mapping)
            ->setParameter('rounds', $ids, ArrayParameterType::BINARY)
            ->setHint(Query::HINT_REFRESH, true)
            ->getResult()
        ;
    }

    /**
     * The member is matched in a subquery, so the walkers joined in are all walkers of the round.
     */
    #[Override]
    public function withWalker(Uuid $memberId): array
    {
        /** @var list<Round> */
        return $this->entityManager
            ->createQuery(\sprintf(
                self::WITH_WHAT_A_LIST_READS . ' WHERE EXISTS (SELECT 1 FROM %s w WHERE w.round = r AND w.memberId = :member) ORDER BY r.startsAt, r.id',
                Round::class,
                Participation::class,
            ))
            ->setParameter('member', $memberId, 'uuid')
            ->getResult()
        ;
    }

    #[Override]
    public function forWalker(WalkerRoundQuery $query): array
    {
        $rounds = $this->entityManager
            ->createQueryBuilder()
            ->select('r')
            ->from(Round::class, 'r')
            ->andWhere(\sprintf('EXISTS (SELECT 1 FROM %s p WHERE p.round = r AND p.memberId = :member)', Participation::class))
            ->setParameter('member', $query->memberId, 'uuid')
            ->orderBy('r.startsAt', $query->newestFirst ? 'DESC' : 'ASC')
            ->addOrderBy('r.id', $query->newestFirst ? 'DESC' : 'ASC')
            ->setMaxResults($query->limit)
        ;
        if (null !== $query->period) {
            $rounds
                ->andWhere('r.startsAt >= :from AND r.startsAt < :to')
                ->setParameter('from', $query->period->from, 'utc_datetime_immutable')
                ->setParameter('to', $query->period->to, 'utc_datetime_immutable')
            ;
        }

        match ($query->view) {
            WalkerRoundView::Upcoming => $rounds->andWhere('r.startsAt > :now')->setParameter('now', $query->now, 'utc_datetime_immutable'),
            WalkerRoundView::ToReport => self::walkedWithoutReport($rounds)->setParameter('now', $query->now, 'utc_datetime_immutable'),
            WalkerRoundView::All => $rounds,
        };

        /** @var list<Round> $found */
        $found = $rounds->getQuery()->getResult();
        $this->loadWhatAListReads($found);

        return $found;
    }

    /**
     * A query of its own, as the limit of forWalker() would count joined rows instead of rounds. The entity manager
     * holds the rounds already and fills in what this query reads.
     *
     * @param list<Round> $rounds
     */
    private function loadWhatAListReads(array $rounds): void
    {
        if ([] === $rounds) {
            return;
        }

        $this->entityManager
            ->createQuery(\sprintf(self::WITH_WHAT_A_LIST_READS . ' WHERE r.id IN (:rounds)', Round::class))
            ->setParameter('rounds', \array_map(static fn(Round $round): string => $round->id()->toBinary(), $rounds), ArrayParameterType::BINARY)
            ->getResult()
        ;
    }

    /**
     * Walked as RoundStatus derives it: started, not cancelled, and at least the minimum of walkers.
     */
    private static function walkedWithoutReport(QueryBuilder $rounds): QueryBuilder
    {
        return $rounds
            ->andWhere('r.startsAt <= :now AND r.cancellation.at IS NULL')
            ->andWhere(\sprintf('(SELECT COUNT(s) FROM %s s WHERE s.round = r) >= r.staffingRule.minimumWalkers', Participation::class))
            ->andWhere(\sprintf('NOT EXISTS (SELECT 1 FROM %s rr WHERE rr.round = r)', RoundReport::class))
        ;
    }
}
