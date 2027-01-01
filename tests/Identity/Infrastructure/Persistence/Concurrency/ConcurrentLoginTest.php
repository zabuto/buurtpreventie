<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Persistence\Concurrency;

use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundKernel;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundRaceTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * One login code or invitation presented twice at the same moment, in the order RoundRaceTestCase explains. Both
 * requests would find it unused without the lock on its row.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentLoginTest extends RoundRaceTestCase
{
    #[Test]
    public function a_login_code_typed_twice_at_once_logs_in_once(): void
    {
        $member = $this->walker();
        $this->storeLoginCode($member);

        $this->connection->beginTransaction();
        $this->handlers->loginCodes->accept(RoundKernel::challengeId($member), RoundKernel::LOGIN_CODE);
        $outcome = $this->whileHoldingTheLock('use-code', $member, $member);

        $this->assertSame('LoginRefused', $outcome);
    }

    #[Test]
    public function an_invitation_opened_twice_at_once_logs_in_once(): void
    {
        $member = $this->walker();
        $this->storeInvitation($member);

        $this->connection->beginTransaction();
        $this->handlers->invitations->accept(RoundKernel::invitationSecret($member));
        $outcome = $this->whileHoldingTheLock('accept-invitation', $member, $member);

        $this->assertSame('LoginRefused', $outcome);
    }
}
