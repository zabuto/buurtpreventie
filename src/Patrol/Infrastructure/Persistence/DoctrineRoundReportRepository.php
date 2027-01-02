<?php

declare(strict_types=1);

namespace App\Patrol\Infrastructure\Persistence;

use App\Patrol\Domain\Round\RoundReport;
use App\Patrol\Domain\Round\RoundReportRepository;
use App\Shared\Domain\NotFound;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineRoundReportRepository implements RoundReportRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * A query, as find() with a lock refreshes a report the entity manager already holds, which its readonly properties
     * refuse.
     */
    #[Override]
    public function getForUpdate(Uuid $id): RoundReport
    {
        /** @var RoundReport|null $report */
        $report = $this->entityManager
            ->createQuery(\sprintf('SELECT r FROM %s r WHERE r.id = :id', RoundReport::class))
            ->setParameter('id', $id, 'uuid')
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult()
        ;

        return $report ?? throw NotFound::forId('round report', $id);
    }

    #[Override]
    public function byAuthor(Uuid $authorId): array
    {
        /** @var list<RoundReport> */
        return $this->entityManager
            ->createQuery(\sprintf(
                'SELECT rr, r, o FROM %s rr JOIN rr.round r JOIN rr.outcome o WHERE rr.authorId = :author ORDER BY rr.reportedAt, rr.id',
                RoundReport::class,
            ))
            ->setParameter('author', $authorId, 'uuid')
            ->getResult()
        ;
    }
}
