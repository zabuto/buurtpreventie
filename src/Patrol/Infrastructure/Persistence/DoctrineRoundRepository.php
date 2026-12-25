<?php

declare(strict_types=1);

namespace App\Patrol\Infrastructure\Persistence;

use App\Patrol\Domain\Catalogue\MeetingPoint;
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
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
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

    /**
     * One locking query fetches the round with its walkers. The refresh hint makes it overwrite walkers the entity
     * manager loaded earlier, which a plain read may have taken from an older snapshot.
     */
    #[Override]
    public function getForUpdate(Uuid $id): Round
    {
        /** @var Round|null $round */
        $round = $this->entityManager
            ->createQuery(\sprintf('SELECT r, p FROM %s r LEFT JOIN r.participations p WHERE r.id = :id', Round::class))
            ->setParameter('id', $id, 'uuid')
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult()
        ;

        return $round ?? throw NotFound::forId('round', $id);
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
     * The member is matched in a join of its own: filtering the walkers fetched with the round would load each round
     * with only this member as walker, and a subquery reads an older snapshot than the lock does. The walkers come
     * from the locking read and overwrite those loaded earlier, as in getForUpdate().
     */
    #[Override]
    public function upcomingWithWalker(Uuid $memberId, DateTimeImmutable $now): array
    {
        /** @var list<Round> */
        return $this->entityManager
            ->createQuery(\sprintf(
                'SELECT r, p FROM %s r JOIN %s own WITH own.round = r AND own.memberId = :member LEFT JOIN r.participations p WHERE r.startsAt > :now ORDER BY r.startsAt, r.id',
                Round::class,
                Participation::class,
            ))
            ->setParameter('now', $now, 'utc_datetime_immutable')
            ->setParameter('member', $memberId, 'uuid')
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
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
