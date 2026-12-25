<?php

declare(strict_types=1);

namespace App\Patrol\Infrastructure\Persistence;

use App\Patrol\Domain\Round\BuddyMailDays;
use App\Shared\Domain\LocalDay;
use Doctrine\DBAL\Connection;
use Override;

final readonly class DoctrineBuddyMailDays implements BuddyMailDays
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * One statement that adds the row or waits for whoever is adding it; MariaDB and MySQL report no affected row when
     * the row was there.
     */
    #[Override]
    public function claim(LocalDay $day): bool
    {
        $affected = $this->connection->executeStatement(
            'INSERT INTO buddy_mail_day (local_day) VALUES (:day) ON DUPLICATE KEY UPDATE local_day = local_day',
            ['day' => $day->date()],
        );

        return $affected > 0;
    }
}
