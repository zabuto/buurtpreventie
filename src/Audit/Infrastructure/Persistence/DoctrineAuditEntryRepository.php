<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure\Persistence;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\AuditEntry;
use App\Audit\Domain\AuditEntryRepository;
use App\Audit\Domain\AuditFilter;
use App\Audit\Domain\ChainLink;
use App\Audit\Domain\EntryCursor;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use LogicException;
use Override;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineAuditEntryRepository implements AuditEntryRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DoctrineChainHeads $heads,
    ) {
    }

    #[Override]
    public function byActor(Uuid $memberId, ?EntryCursor $before, int $limit, ?string $exceptSubjectType = null): array
    {
        $query = $this->entityManager
            ->createQueryBuilder()
            ->from(AuditEntry::class, 'e')
            ->where('e.actorId = :member')
            ->setParameter('member', $memberId, 'uuid')
        ;
        if (null !== $before) {
            $query
                ->andWhere('e.occurredAt < :lastAt OR (e.occurredAt = :lastAt AND e.id < :lastId)')
                ->setParameter('lastAt', $before->occurredAt, 'utc_datetime_immutable')
                ->setParameter('lastId', $before->id, 'uuid')
            ;
        }

        if (null !== $exceptSubjectType) {
            $query->andWhere('e.subjectType <> :except')->setParameter('except', $exceptSubjectType);
        }

        return $this->newestFirst($query, $limit);
    }

    #[Override]
    public function bySubject(string $subjectType, Uuid $subjectId): array
    {
        /** @var list<AuditEntry> */
        return $this->entityManager
            ->createQueryBuilder()
            ->select('e')
            ->from(AuditEntry::class, 'e')
            ->where('e.subjectId = :subject')
            ->andWhere('e.subjectType = :type')
            ->setParameter('subject', $subjectId, 'uuid')
            ->setParameter('type', $subjectType)
            ->orderBy('e.occurredAt', 'ASC')
            ->addOrderBy('e.id', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    #[Override]
    public function matching(AuditFilter $filter, int $offset, int $limit): array
    {
        return $this->newestFirst($this->filtered($filter)->setFirstResult($offset), $limit);
    }

    #[Override]
    public function matchingOlderThan(?AuditEntry $last, AuditFilter $filter, int $limit): array
    {
        $query = $this->filtered($filter);
        if (null !== $last) {
            $query
                ->andWhere('e.occurredAt < :lastAt OR (e.occurredAt = :lastAt AND e.id < :lastId)')
                ->setParameter('lastAt', $last->occurredAt(), 'utc_datetime_immutable')
                ->setParameter('lastId', $last->id(), 'uuid')
            ;
        }

        return $this->newestFirst($query, $limit);
    }

    /**
     * @return list<AuditEntry> outside the entity manager, as a file of every entry reads thousands
     */
    private function newestFirst(QueryBuilder $query, int $limit): array
    {
        /** @var list<AuditEntry> $entries */
        $entries = $query
            ->select('e')
            ->orderBy('e.occurredAt', 'DESC')
            ->addOrderBy('e.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult()
        ;
        foreach ($entries as $entry) {
            $this->entityManager->detach($entry);
        }

        return $entries;
    }

    #[Override]
    public function countMatching(AuditFilter $filter): int
    {
        return (int) $this->filtered($filter)->select('COUNT(e.id)')->getQuery()->getSingleScalarResult();
    }

    private function filtered(AuditFilter $filter): QueryBuilder
    {
        $query = $this->entityManager->createQueryBuilder()->from(AuditEntry::class, 'e');
        if (null !== $filter->member) {
            $query
                ->andWhere("e.actorId = :member OR (e.subjectType = 'member' AND e.subjectId = :member)")
                ->setParameter('member', $filter->member, 'uuid')
            ;
        }

        if (null !== $filter->action) {
            $query->andWhere('e.action = :action')->setParameter('action', $filter->action);
        }

        if (null !== $filter->from) {
            $query->andWhere('e.occurredAt >= :from')->setParameter('from', $filter->from, 'utc_datetime_immutable');
        }

        if (null !== $filter->to) {
            $query->andWhere('e.occurredAt < :to')->setParameter('to', $filter->to, 'utc_datetime_immutable');
        }
        if (null !== $filter->exceptSubjectType) {
            $query->andWhere('e.subjectType <> :except')->setParameter('except', $filter->exceptSubjectType);
        }

        return $query;
    }

    /**
     * One bulk update: a member may have thousands of entries, and loading each would cost as many objects.
     */
    #[Override]
    public function eraseActorName(Uuid $memberId): void
    {
        $this->entityManager
            ->createQuery(\sprintf('UPDATE %s e SET e.actorName = NULL WHERE e.actorId = :member', AuditEntry::class))
            ->setParameter('member', $memberId, 'uuid')
            ->execute()
        ;
    }

    /**
     * Two bulk updates, each on an index of its own: one with both conditions may scan and lock the whole log.
     */
    #[Override]
    public function eraseChangesAbout(Uuid $memberId): void
    {
        $this->entityManager
            ->createQuery(\sprintf("UPDATE %s e SET e.changes = NULL WHERE e.subjectType = 'member' AND e.subjectId = :member", AuditEntry::class))
            ->setParameter('member', $memberId, 'uuid')
            ->execute()
        ;
        $this->entityManager
            ->createQuery(\sprintf("UPDATE %s e SET e.changes = NULL WHERE e.subjectType = 'api_token' AND e.actorId = :member", AuditEntry::class))
            ->setParameter('member', $memberId, 'uuid')
            ->execute()
        ;
    }

    /**
     * A locking read, as a plain one shows the log as it was when the transaction started. It waits for nobody: every
     * writer of an entry holds the head.
     */
    #[Override]
    public function isErased(Uuid $memberId): bool
    {
        $erasures = $this->entityManager
            ->createQueryBuilder()
            ->select('e.id')
            ->from(AuditEntry::class, 'e')
            ->where('e.subjectId = :member')
            ->andWhere("e.subjectType = 'member'")
            ->andWhere('e.action = :action')
            ->setParameter('member', $memberId, 'uuid')
            ->setParameter('action', AuditEntry::NAME_ERASED)
            ->setMaxResults(1)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_READ)
            ->getScalarResult()
        ;

        return [] !== $erasures;
    }

    #[Override]
    public function lockHead(AuditChain $chain): ChainLink
    {
        return $this->heads->lock($chain);
    }

    /**
     * Flushed at once: the next lock in the same transaction refreshes the head from the database, and would read it
     * unmoved otherwise.
     */
    #[Override]
    public function append(AuditEntry $entry): void
    {
        $link = $entry->chainLink();
        if (null === $link) {
            throw new LogicException(\sprintf('Audit entry %s is not linked to the chain.', $entry->id()));
        }

        $this->entityManager->persist($entry);
        $this->heads->move($entry->chain(), $link);
        $this->entityManager->flush();
    }

    #[Override]
    public function head(AuditChain $chain): ChainLink
    {
        return $this->heads->of($chain);
    }

    /**
     * Detached, so walking a long log does not keep every entry in memory.
     */
    #[Override]
    public function chainAfter(AuditChain $chain, int $position, int $limit): array
    {
        /** @var list<AuditEntry> $entries */
        $entries = $this->entityManager
            ->createQueryBuilder()
            ->select('e')
            ->from(AuditEntry::class, 'e')
            ->where('e.chain = :chain')
            ->andWhere('e.chainPosition > :position')
            ->setParameter('chain', $chain->value)
            ->setParameter('position', $position)
            ->orderBy('e.chainPosition', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult()
        ;
        foreach ($entries as $entry) {
            $this->entityManager->detach($entry);
        }

        return $entries;
    }

    #[Override]
    public function firstBeforeStart(AuditChain $chain): ?int
    {
        $position = $this->entityManager
            ->createQueryBuilder()
            ->select('MIN(e.chainPosition)')
            ->from(AuditEntry::class, 'e')
            ->where('e.chain = :chain')
            ->andWhere('e.chainPosition < 1')
            ->setParameter('chain', $chain->value)
            ->getQuery()
            ->getSingleScalarResult()
        ;

        return null === $position ? null : (int) $position;
    }

    #[Override]
    public function countOutsideChains(): int
    {
        return (int) $this->entityManager
            ->createQueryBuilder()
            ->select('COUNT(e.id)')
            ->from(AuditEntry::class, 'e')
            ->where('e.chain NOT IN (:chains)')
            ->setParameter('chains', \array_column(AuditChain::cases(), 'value'))
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }
}
