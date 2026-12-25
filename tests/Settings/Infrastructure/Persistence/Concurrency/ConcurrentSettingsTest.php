<?php

declare(strict_types=1);

namespace App\Tests\Settings\Infrastructure\Persistence\Concurrency;

use App\Settings\UseCase\ChangeSettings\ChangeSettings;
use App\Shared\Domain\Role;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundRaceTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * Two changes of the settings at the same moment, in the order RoundRaceTestCase explains.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentSettingsTest extends RoundRaceTestCase
{
    /**
     * Without a valid pair no round can be planned until an admin repairs it.
     */
    #[Test]
    public function a_maximum_below_a_minimum_that_another_admin_just_raised_is_refused(): void
    {
        $admin = $this->member(Role::Admin);
        $other = $this->member(Role::Admin);
        $this->connection->executeStatement("INSERT INTO setting (name, value) VALUES ('patrol.minimum_walkers', '2'), ('patrol.maximum_walkers', '7')");

        $this->connection->beginTransaction();
        $this->asAdmin($admin, fn() => ($this->handlers->changeSettings)(new ChangeSettings(minimumWalkers: 6)));
        $outcome = $this->whileHoldingTheLock('limit-walkers', $other, $other);

        $this->assertSame(
            ['InvalidStaffingDefaults', 1],
            [$outcome, $this->numberOf("SELECT COUNT(*) FROM setting WHERE name = 'patrol.maximum_walkers' AND value = '7'")],
        );
    }
}
