<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Override;

/**
 * Gives MariaDB the locking reads MySQL and older MariaDB versions have: a locking read returns the latest commit, also
 * after an earlier read in the same transaction. With innodb_snapshot_isolation, on by default from MariaDB 11.6.2, it
 * fails with error 1020 instead, for the second of any two requests that write an audit entry at once.
 */
#[AsMiddleware]
final readonly class SnapshotIsolationOff implements Middleware
{
    #[Override]
    public function wrap(Driver $driver): Driver
    {
        return new SnapshotIsolationOffDriver($driver);
    }
}
