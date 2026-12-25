<?php

declare(strict_types=1);

namespace App\Patrol\Infrastructure\Persistence;

use App\Patrol\Domain\Round\BuddyMailing;
use App\Patrol\Domain\Round\BuddyMailings;
use App\Shared\Domain\LocalDay;
use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineBuddyMailings implements BuddyMailings
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Override]
    public function lastSentAt(array $memberIds): array
    {
        if ([] === $memberIds) {
            return [];
        }

        /** @var list<array{memberId: Uuid, lastSentAt: DateTimeImmutable}> $rows */
        $rows = $this->entityManager
            ->createQuery(\sprintf('SELECT b.memberId, b.lastSentAt FROM %s b WHERE b.memberId IN (:members)', BuddyMailing::class))
            ->setParameter('members', \array_map(static fn(Uuid $id): string => $id->toBinary(), $memberIds), ArrayParameterType::BINARY)
            ->getResult()
        ;

        $moments = [];
        foreach ($rows as $row) {
            $moments[$row['memberId']->toRfc4122()] = $row['lastSentAt'];
        }

        return $moments;
    }

    /**
     * One statement that adds or locks the row and changes it only when the last mail was on an earlier day; MariaDB
     * and MySQL report no affected row when nothing changed.
     */
    #[Override]
    public function claim(Uuid $memberId, DateTimeImmutable $now): bool
    {
        $affected = $this->entityManager
            ->getConnection()
            ->executeStatement(
                'INSERT INTO buddy_mailing (member_id, last_sent_at) VALUES (:member, :now) ON DUPLICATE KEY UPDATE last_sent_at = IF(last_sent_at < :today, :now, last_sent_at)',
                ['member' => $memberId, 'now' => $now, 'today' => LocalDay::of($now)->startsAt()],
                ['member' => 'uuid', 'now' => 'utc_datetime_immutable', 'today' => 'utc_datetime_immutable'],
            )
        ;

        return $affected > 0;
    }

    #[Override]
    public function forget(Uuid $memberId): void
    {
        $this->entityManager->getConnection()->executeStatement('DELETE FROM buddy_mailing WHERE member_id = ?', [$memberId], ['uuid']);
    }
}
