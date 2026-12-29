<?php

declare(strict_types=1);

namespace App\Patrol\Infrastructure\Persistence;

use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundComment;
use App\Patrol\Domain\Round\RoundCommentRepository;
use App\Shared\Domain\NotFound;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineRoundCommentRepository implements RoundCommentRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * A query, as find() with a lock refreshes a comment the entity manager already holds, which its readonly properties
     * refuse.
     */
    #[Override]
    public function getForUpdate(Uuid $id): RoundComment
    {
        /** @var RoundComment|null $comment */
        $comment = $this->entityManager
            ->createQuery(\sprintf('SELECT c FROM %s c WHERE c.id = :id', RoundComment::class))
            ->setParameter('id', $id, 'uuid')
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult()
        ;

        return $comment ?? throw NotFound::forId('round comment', $id);
    }

    #[Override]
    public function add(RoundComment $roundComment): void
    {
        $this->entityManager->persist($roundComment);
    }

    #[Override]
    public function remove(RoundComment $roundComment): void
    {
        $this->entityManager->remove($roundComment);
    }

    #[Override]
    public function forRound(Round $round): array
    {
        return $this->entityManager
            ->getRepository(RoundComment::class)
            ->findBy(['round' => $round], ['postedAt' => 'ASC', 'id' => 'ASC'])
        ;
    }

    #[Override]
    public function byAuthor(Uuid $authorId): array
    {
        return $this->entityManager
            ->getRepository(RoundComment::class)
            ->findBy(['authorId' => $authorId], ['postedAt' => 'ASC', 'id' => 'ASC'])
        ;
    }
}
