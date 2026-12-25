<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Persistence;

use App\Settings\Domain\Setting;
use App\Settings\Domain\SettingRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Override;

final readonly class DoctrineSettingRepository implements SettingRepository
{
    /** No setting: the row that every change locks, as a table without rows has nothing to lock. */
    private const string LOCK = 'lock';

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Override]
    public function find(string $name): ?Setting
    {
        return $this->entityManager->find(Setting::class, $name);
    }

    #[Override]
    public function all(): array
    {
        /** @var list<Setting> */
        return $this->entityManager
            ->createQuery(\sprintf('SELECT s FROM %s s WHERE s.name <> :lock', Setting::class))
            ->setParameter('lock', self::LOCK)
            ->getResult()
        ;
    }

    #[Override]
    public function allForUpdate(): array
    {
        $this->lock();

        /** @var list<Setting> */
        return $this->entityManager
            ->createQuery(\sprintf('SELECT s FROM %s s WHERE s.name <> :lock', Setting::class))
            ->setParameter('lock', self::LOCK)
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getResult()
        ;
    }

    #[Override]
    public function findForUpdate(string $name): ?Setting
    {
        return \array_find($this->allForUpdate(), static fn(Setting $setting): bool => $setting->name() === $name);
    }

    #[Override]
    public function add(Setting $setting): void
    {
        $this->entityManager->persist($setting);
    }

    #[Override]
    public function remove(Setting $setting): void
    {
        $this->entityManager->remove($setting);
    }

    /**
     * One statement that adds the row or locks the one there is, so two first changes cannot both find it missing.
     */
    private function lock(): void
    {
        $this->entityManager
            ->getConnection()
            ->executeStatement("INSERT INTO setting (name, value) VALUES (?, '') ON DUPLICATE KEY UPDATE value = value", [self::LOCK])
        ;
    }
}
