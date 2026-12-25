<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Doctrine;

use App\Shared\Infrastructure\Doctrine\SnapshotIsolationOff;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SnapshotIsolationOffTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function serverVersions(): iterable
    {
        yield 'the first MariaDB with it on by default' => ['11.6.2-MariaDB', ['SET SESSION innodb_snapshot_isolation = OFF']];
        yield 'a MariaDB behind the compatibility prefix' => ['5.5.5-11.8.3-MariaDB-ubu2404', ['SET SESSION innodb_snapshot_isolation = OFF']];
        yield 'the last MariaDB with it off by default' => ['11.6.1-MariaDB', []];
        yield 'the oldest supported MariaDB' => ['10.11.0-MariaDB', []];
        yield 'a MySQL, which does not know it' => ['12.0.0', []];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('serverVersions')]
    #[Test]
    public function it_turns_snapshot_isolation_off_where_it_is_on_by_default(string $serverVersion, array $expected): void
    {
        $executed = [];
        $connection = self::createStub(Connection::class);
        $connection->method('getServerVersion')->willReturn($serverVersion);
        $connection
            ->method('exec')
            ->willReturnCallback(static function (string $sql) use (&$executed): int {
                $executed[] = $sql;

                return 0;
            })
        ;
        $driver = self::createStub(Driver::class);
        $driver->method('connect')->willReturn($connection);

        new SnapshotIsolationOff()
            ->wrap($driver)
            ->connect([])
        ;

        $this->assertSame($expected, $executed);
    }
}
