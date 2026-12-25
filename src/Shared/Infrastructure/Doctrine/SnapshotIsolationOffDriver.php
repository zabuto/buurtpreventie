<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Override;
use SensitiveParameter;

final class SnapshotIsolationOffDriver extends AbstractDriverMiddleware
{
    private const string ON_BY_DEFAULT_FROM = '11.6.2';

    #[Override]
    public function connect(#[SensitiveParameter] array $params): Connection
    {
        $connection = parent::connect($params);
        if (self::isOnByDefault($connection->getServerVersion())) {
            $connection->exec('SET SESSION innodb_snapshot_isolation = OFF');
        }

        return $connection;
    }

    /**
     * @param string $serverVersion such as 11.8.3-MariaDB-ubu2404, for some clients with 5.5.5- in front
     */
    private static function isOnByDefault(string $serverVersion): bool
    {
        return (
            1 === \preg_match('/(\d+\.\d+\.\d+)-MariaDB/i', $serverVersion, $matches)
                && \version_compare($matches[1], self::ON_BY_DEFAULT_FROM, '>=')
        );
    }
}
