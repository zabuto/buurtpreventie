<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Doctrine;

use App\Tests\Database\TestDatabase;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('database')]
final class SnapshotIsolationOffDatabaseTest extends KernelTestCase
{
    #[Test]
    public function it_leaves_snapshot_isolation_off_on_every_server_that_knows_it(): void
    {
        TestDatabase::require();
        $connection = self::getContainer()->get(Connection::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(Connection::class, $connection);

        $values = $connection->fetchAllKeyValue("SHOW VARIABLES LIKE 'innodb_snapshot_isolation'");

        $this->assertNotSame('ON', $values['innodb_snapshot_isolation'] ?? 'OFF');
    }
}
