<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence;

use App\Identity\Domain\ApiToken;
use App\Identity\Domain\ApiTokenRepository;
use App\Shared\Domain\NotFound;
use DateTimeImmutable;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use SensitiveParameter;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineApiTokenRepository implements ApiTokenRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Override]
    public function get(Uuid $id): ApiToken
    {
        return $this->entityManager->find(ApiToken::class, $id) ?? throw NotFound::forId('API token', $id);
    }

    /**
     * A query, as find() with a lock refreshes a token the entity manager already holds, which its readonly properties
     * refuse.
     */
    #[Override]
    public function getForUpdate(Uuid $id): ApiToken
    {
        /** @var ApiToken|null $token */
        $token = $this->entityManager
            ->createQuery(\sprintf('SELECT t FROM %s t WHERE t.id = :id', ApiToken::class))
            ->setParameter('id', $id, 'uuid')
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult()
        ;

        return $token ?? throw NotFound::forId('API token', $id);
    }

    #[Override]
    public function add(#[SensitiveParameter] ApiToken $token): void
    {
        $this->entityManager->persist($token);
    }

    #[Override]
    public function ofMember(Uuid $memberId): array
    {
        return $this->entityManager->getRepository(ApiToken::class)->findBy(['memberId' => $memberId]);
    }

    #[Override]
    public function ofMemberForUpdate(Uuid $memberId): array
    {
        /** @var list<ApiToken> */
        return $this->entityManager
            ->createQuery(\sprintf('SELECT t FROM %s t WHERE t.memberId = :memberId', ApiToken::class))
            ->setParameter('memberId', $memberId, 'uuid')
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getResult()
        ;
    }

    #[Override]
    public function usableAt(DateTimeImmutable $now): array
    {
        /** @var list<ApiToken> */
        return $this->entityManager
            ->createQueryBuilder()
            ->select('token')
            ->from(ApiToken::class, 'token')
            ->where('token.revokedAt IS NULL')
            ->andWhere('token.expiresAt > :now')
            ->setParameter('now', $now, 'utc_datetime_immutable')
            ->getQuery()
            ->getResult()
        ;
    }

    #[Override]
    public function bySecretHash(#[SensitiveParameter] string $secretHash): ?ApiToken
    {
        return $this->entityManager->getRepository(ApiToken::class)->findOneBy(['secretHash' => $secretHash]);
    }

    #[Override]
    public function removeAllOf(Uuid $memberId): void
    {
        foreach ($this->entityManager->getRepository(ApiToken::class)->findBy(['memberId' => $memberId]) as $token) {
            $this->entityManager->remove($token);
        }
    }
}
