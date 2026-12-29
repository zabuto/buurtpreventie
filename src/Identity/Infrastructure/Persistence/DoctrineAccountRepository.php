<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence;

use App\Identity\Domain\Account;
use App\Identity\Domain\AccountRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineAccountRepository implements AccountRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Override]
    public function ofMember(Uuid $memberId): ?Account
    {
        return $this->entityManager->getRepository(Account::class)->findOneBy(['memberId' => $memberId]);
    }

    /**
     * The locking read overwrites the account in the entity manager, so what this transaction changed is written first.
     */
    #[Override]
    public function ofMemberForUpdate(Uuid $memberId): ?Account
    {
        $this->entityManager->flush();
        $account = $this->ofMember($memberId);

        return null === $account ? null : $this->entityManager->find(Account::class, $account->id(), LockMode::PESSIMISTIC_WRITE);
    }

    #[Override]
    public function add(Account $account): void
    {
        $this->entityManager->persist($account);
    }

    #[Override]
    public function removeOf(Uuid $memberId): void
    {
        $account = $this->ofMember($memberId);
        if (null !== $account) {
            $this->entityManager->remove($account);
        }
    }
}
