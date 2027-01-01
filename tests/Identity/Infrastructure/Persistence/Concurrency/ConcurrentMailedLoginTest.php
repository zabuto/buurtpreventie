<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Persistence\Concurrency;

use App\Identity\UseCase\IssueInvitation\IssueInvitation;
use App\Identity\UseCase\IssueInvitation\IssueInvitationOutput;
use App\Membership\UseCase\ChangeMember\ChangeMember;
use App\Shared\Domain\Role;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundRaceTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Uid\Uuid;

/**
 * A login mailed while an admin changes the address of the member, or while that member logs in, in the order
 * RoundRaceTestCase explains.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentMailedLoginTest extends RoundRaceTestCase
{
    #[Test]
    public function a_login_code_asked_for_an_address_that_is_being_replaced_opens_nothing(): void
    {
        $member = $this->walker();

        $this->changeTheAddressOf($member);
        $outcome = $this->whileHoldingTheLock('request-code', $member, $member);

        $this->assertSame(
            ['done', 0],
            [$outcome, $this->numberOf('SELECT COUNT(*) FROM login_challenge WHERE member_id = ?', $member)],
        );
    }

    #[Test]
    public function an_invitation_sent_while_the_address_is_being_replaced_goes_to_the_new_address(): void
    {
        $member = $this->walker();

        $this->changeTheAddressOf($member);
        $outcome = $this->whileHoldingTheLock('invite', $member, Uuid::v7());

        $this->assertSame('mailed new-' . $member->toString() . '@example.org', $outcome);
    }

    #[Test]
    public function an_invitation_sent_while_the_member_logs_in_opens_nothing(): void
    {
        $member = $this->walker();
        $this->startAfresh();
        $this->connection->beginTransaction();
        $this->asAdmin(Uuid::v7(), fn(): IssueInvitationOutput => ($this->handlers->invite)(new IssueInvitation($member->toRfc4122())));

        $outcome = $this->whileHoldingTheLock('log-in', $member, $member);

        $this->assertSame(
            ['done', 1, 0],
            [
                $outcome,
                $this->numberOf('SELECT COUNT(*) FROM invitation WHERE member_id = ?', $member),
                $this->numberOf('SELECT COUNT(*) FROM invitation WHERE member_id = ? AND expires_at > UTC_TIMESTAMP()', $member),
            ],
        );
    }

    private function changeTheAddressOf(Uuid $member): void
    {
        $admin = $this->member(Role::Admin);
        $this->startAfresh();
        $this->connection->beginTransaction();
        $this->asAdmin($admin, fn() => ($this->handlers->changeMember)(
            new ChangeMember($member->toRfc4122(), email: 'new-' . $member->toString() . '@example.org'),
        ));
    }
}
