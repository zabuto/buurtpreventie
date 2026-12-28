<?php

declare(strict_types=1);

namespace App\Tests\Membership\Infrastructure\Persistence\Concurrency;

use App\Identity\UseCase\IssueInvitation\IssueInvitation;
use App\Identity\UseCase\IssueInvitation\IssueInvitationOutput;
use App\Membership\UseCase\ChangeMemberRoles\ChangeMemberRoles;
use App\Membership\UseCase\EraseMember\EraseMember;
use App\Shared\Domain\Role;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundRaceTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Uid\Uuid;

/**
 * Two changes to members at the same moment, in the order RoundRaceTestCase explains.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentMemberTest extends RoundRaceTestCase
{
    #[Test]
    public function a_change_of_contact_details_while_the_member_is_erased_leaves_nothing_on_the_member(): void
    {
        $member = $this->walker();

        $this->connection->beginTransaction();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->erase)(new EraseMember($member->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('change-phone', $member, $member);

        $this->assertSame(
            ['MemberErased', 0],
            [$outcome, $this->numberOf('SELECT COUNT(*) FROM member WHERE id = ? AND phone IS NOT NULL', $member)],
        );
    }

    /**
     * The round has started, so the erasure leaves it alone and the comment waits for the head of the audit chain only.
     */
    #[Test]
    public function a_comment_of_a_member_who_is_erased_joins_the_log_without_their_name(): void
    {
        $member = $this->walker();
        $round = $this->walkedRound($member);

        $this->connection->beginTransaction();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->erase)(new EraseMember($member->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('comment', $round, $member);

        $this->assertSame(
            ['done', 1, 0],
            [
                $outcome,
                $this->numberOf("SELECT COUNT(*) FROM audit_entry WHERE actor_id = ? AND action = 'comment.added'", $member),
                $this->numberOf('SELECT COUNT(*) FROM audit_entry WHERE actor_id = ? AND actor_name IS NOT NULL', $member),
            ],
        );
    }

    #[Test]
    public function a_reset_of_mcp_while_a_picked_member_is_erased_records_no_change_of_that_member(): void
    {
        $member = $this->walker();
        $this->connection->executeStatement('UPDATE member SET mcp_allowed = 1 WHERE id = ?', [$member->toBinary()]);
        $this->startAfresh();

        $this->connection->beginTransaction();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->erase)(new EraseMember($member->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('reset-mcp', $member, Uuid::v7());

        $this->assertSame(
            ['done', 0],
            [$outcome, $this->numberOf("SELECT COUNT(*) FROM audit_entry WHERE subject_id = ? AND action = 'member.changed'", $member)],
        );
    }

    #[Test]
    public function two_admins_taking_each_others_role_at_once_leave_one_admin(): void
    {
        $first = $this->member(Role::Admin);
        $second = $this->member(Role::Admin);

        $this->connection->beginTransaction();
        $this->asAdmin($first, fn() => ($this->handlers->changeRoles)(new ChangeMemberRoles($second->toRfc4122(), ['walker'])));
        $outcome = $this->whileHoldingTheLock('demote', $first, $second);

        $this->assertSame(
            ['LastAdmin', 1],
            [$outcome, $this->numberOf("SELECT COUNT(*) FROM member WHERE id IN (?, ?) AND roles = 'admin'", $first, $second)],
        );
    }

    #[Test]
    public function an_invitation_issued_while_the_member_is_deactivated_cannot_be_accepted(): void
    {
        $member = $this->walker();
        $admin = $this->member(Role::Admin);

        $this->connection->beginTransaction();
        $this->asAdmin($admin, fn(): IssueInvitationOutput => ($this->handlers->invite)(new IssueInvitation($member->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('deactivate', $member, $admin);

        $this->assertSame(
            ['done', 1, 0],
            [
                $outcome,
                $this->numberOf('SELECT COUNT(*) FROM invitation WHERE member_id = ?', $member),
                $this->numberOf('SELECT COUNT(*) FROM invitation WHERE member_id = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()', $member),
            ],
        );
    }
}
