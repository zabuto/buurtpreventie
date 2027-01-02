<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence\Concurrency;

use App\Membership\UseCase\ChangeMemberRoles\ChangeMemberRoles;
use App\Membership\UseCase\DeactivateMember\DeactivateMember;
use App\Patrol\Domain\Round\RoundRepository;
use App\Patrol\UseCase\CancelRound\CancelRound;
use App\Patrol\UseCase\DeleteRound\DeleteRound;
use App\Patrol\UseCase\NotifyBuddyNeeded\NotifyBuddyNeeded;
use App\Patrol\UseCase\ReportRoundResult\ReportRoundResult;
use App\Patrol\UseCase\ReportRoundResult\ReportRoundResultOutput;
use App\Patrol\UseCase\SendReminders\SendReminders;
use App\Patrol\UseCase\WithdrawFromRound\WithdrawFromRound;
use App\Shared\Domain\Actor;
use App\Shared\Domain\Channel;
use App\Shared\Domain\LocalDay;
use App\Shared\Domain\Role;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Uid\Uuid;

/**
 * Without the lock on the round, a second sign-up joins next to the first and a round ends both cancelled and
 * reported.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentRoundTest extends RoundRaceTestCase
{
    private const string A_DAY_AFTER_THE_REMINDERS = '2026-11-16T20:00:00+00:00';
    private const int ENOUGH_ROUNDS_TO_USE_AN_INDEX = 100;

    #[Test]
    public function two_walkers_on_the_last_spot_leave_one_signed_up_and_the_other_refused(): void
    {
        $owner = $this->walker();
        $first = $this->walker();
        $second = $this->walker();
        $round = $this->round($owner, maximumWalkers: 2);

        $this->connection->beginTransaction();
        $this->signUp($round, $first);
        $outcome = $this->whileHoldingTheLock('sign-up', $round, $second);

        $this->assertSame(['RoundIsFull', 2], [$outcome, $this->walkerCount($round)]);
    }

    #[Test]
    public function the_same_walker_signing_up_twice_at_once_is_signed_up_once_without_error(): void
    {
        $owner = $this->walker();
        $walker = $this->walker();
        $round = $this->round($owner, maximumWalkers: 7);

        $this->connection->beginTransaction();
        $this->signUp($round, $walker);
        $outcome = $this->whileHoldingTheLock('sign-up', $round, $walker);

        $this->assertSame(['done', 2], [$outcome, $this->walkerCount($round)]);
    }

    /**
     * The walkers of a round are read with a lock, which also covers the place beside them in the index the database
     * reads. In the index on the round, that is the place after them, so sign-ups wait in the order of the rounds. In the
     * unique one on round and member it is the place of a sign-up on the round before or after too, and two at once then
     * wait for each other, until the database ends one with an error.
     */
    #[Test]
    public function a_sign_up_does_not_wait_for_one_on_the_round_before(): void
    {
        $firstMember = $this->walker();
        $owner = $this->walker();
        $before = $this->round($owner, maximumWalkers: 7);
        $after = $this->round($owner, maximumWalkers: 7);

        $this->connection->beginTransaction();
        $this->rounds()->getForUpdate($before);
        $outcome = $this->besideTheOpenTransaction('sign-up', $after, $firstMember);
        $this->connection->commit();

        $this->assertSame(['done', 2], [$outcome, $this->walkerCount($after)]);
    }

    #[Test]
    public function a_sign_up_while_the_last_walker_leaves_finds_the_round_gone(): void
    {
        $owner = $this->walker();
        $walker = $this->walker();
        $round = $this->round($owner, maximumWalkers: 7);

        $this->connection->beginTransaction();
        $this->handlers->runAs->member(
            new Actor($owner, [Role::Walker]),
            Channel::Console,
            fn() => ($this->handlers->withdraw)(new WithdrawFromRound($round->toRfc4122())),
        );
        $outcome = $this->whileHoldingTheLock('sign-up', $round, $walker);

        $this->assertSame(['NotFound', 0], [$outcome, $this->numberOf('SELECT COUNT(*) FROM round WHERE id = ?', $round)]);
    }

    #[Test]
    public function a_report_while_the_round_is_cancelled_finds_it_not_walked(): void
    {
        $walker = $this->walker();
        $round = $this->walkedRound($walker);
        $outcome = $this->outcome();

        $this->connection->beginTransaction();
        $this->asWalker($walker, fn() => ($this->handlers->cancel)(new CancelRound($round->toRfc4122())));
        $answer = $this->whileHoldingTheLock('report', $round, $walker, $outcome);

        $this->assertSame(
            ['RoundNotWalked', 0, 1],
            [$answer, $this->numberOf('SELECT COUNT(*) FROM round_report WHERE round_id = ?', $round), $this->cancelledCount($round)],
        );
    }

    #[Test]
    public function a_cancellation_while_the_round_is_reported_finds_it_reported(): void
    {
        $walker = $this->walker();
        $round = $this->walkedRound($walker);
        $outcome = $this->outcome();

        $this->connection->beginTransaction();
        $this->asWalker($walker, fn(): ReportRoundResultOutput => ($this->handlers->report)(new ReportRoundResult($round->toRfc4122(), $outcome->toRfc4122())));
        $answer = $this->whileHoldingTheLock('cancel', $round, $walker);

        $this->assertSame(
            ['RoundAlreadyReported', 1, 0],
            [$answer, $this->numberOf('SELECT COUNT(*) FROM round_report WHERE round_id = ?', $round), $this->cancelledCount($round)],
        );
    }

    /**
     * The owner may change a round only while walking it alone, so the walker who joins meanwhile keeps the round.
     */
    #[Test]
    public function an_owner_deleting_the_round_while_a_buddy_signs_up_is_refused(): void
    {
        $owner = $this->walker();
        $buddy = $this->walker();
        $round = $this->round($owner, maximumWalkers: 7);

        $this->connection->beginTransaction();
        $this->signUp($round, $buddy);
        $outcome = $this->whileHoldingTheLock('delete', $round, $owner);

        $this->assertSame(['AccessDenied', 2], [$outcome, $this->walkerCount($round)]);
    }

    #[Test]
    public function an_owner_changing_the_round_while_a_buddy_signs_up_is_refused(): void
    {
        $owner = $this->walker();
        $buddy = $this->walker();
        $round = $this->round($owner, maximumWalkers: 7);

        $this->connection->beginTransaction();
        $this->signUp($round, $buddy);
        $outcome = $this->whileHoldingTheLock('change', $round, $owner);

        $this->assertSame(
            ['AccessDenied', 0],
            [$outcome, $this->numberOf('SELECT COUNT(*) FROM round WHERE id = ? AND start_note IS NOT NULL', $round)],
        );
    }

    #[Test]
    public function a_comment_while_the_round_is_deleted_finds_it_gone(): void
    {
        $owner = $this->walker();
        $round = $this->round($owner, maximumWalkers: 7);

        $this->connection->beginTransaction();
        $this->asWalker($owner, fn() => ($this->handlers->delete)(new DeleteRound($round->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('comment', $round, $owner);

        $this->assertSame(
            ['NotFound', 0],
            [$outcome, $this->numberOf('SELECT COUNT(*) FROM round_comment WHERE round_id = ?', $round)],
        );
    }

    #[Test]
    public function a_member_deactivated_while_a_buddy_signs_up_leaves_the_round_to_the_buddy(): void
    {
        $admin = $this->member(Role::Admin);
        $leaver = $this->walker();
        $buddy = $this->walker();
        $round = $this->round($leaver, maximumWalkers: 7);

        $this->connection->beginTransaction();
        $this->signUp($round, $buddy);
        $outcome = $this->whileHoldingTheLock('deactivate', $leaver, $admin);

        $this->assertSame(
            ['done', 1, 1],
            [
                $outcome,
                $this->numberOf('SELECT COUNT(*) FROM round WHERE id = ?', $round),
                $this->numberOf('SELECT COUNT(*) FROM participation WHERE round_id = ? AND member_id = ?', $round, $buddy),
            ],
        );
    }

    #[Test]
    public function a_member_deactivated_while_the_other_walker_leaves_takes_the_round_along(): void
    {
        $admin = $this->member(Role::Admin);
        $leaver = $this->walker();
        $other = $this->walker();
        $round = $this->round($leaver, maximumWalkers: 7);
        $this->signUp($round, $other);
        $this->startAfresh();

        $this->connection->beginTransaction();
        $this->asWalker($other, fn() => ($this->handlers->withdraw)(new WithdrawFromRound($round->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('deactivate', $leaver, $admin);

        $this->assertSame(['done', 0], [$outcome, $this->numberOf('SELECT COUNT(*) FROM round WHERE id = ?', $round)]);
    }

    #[Test]
    public function a_member_signing_up_while_being_deactivated_is_refused(): void
    {
        $admin = $this->member(Role::Admin);
        $owner = $this->walker();
        $leaver = $this->walker();
        $round = $this->round($owner, maximumWalkers: 7);

        $this->connection->beginTransaction();
        $this->asAdmin($admin, fn() => ($this->handlers->deactivate)(new DeactivateMember($leaver->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('sign-up', $round, $leaver);

        $this->assertSame(['MemberInactive', 1], [$outcome, $this->walkerCount($round)]);
    }

    #[Test]
    public function a_member_signing_up_while_losing_the_role_walker_is_refused(): void
    {
        $admin = $this->member(Role::Admin);
        $owner = $this->walker();
        $leaver = $this->walker();
        $round = $this->round($owner, maximumWalkers: 7);

        $this->connection->beginTransaction();
        $this->asAdmin($admin, fn() => ($this->handlers->changeRoles)(new ChangeMemberRoles($leaver->toRfc4122(), ['analyst'])));
        $outcome = $this->whileHoldingTheLock('sign-up', $round, $leaver);

        $this->assertSame(['AccessDenied', 1], [$outcome, $this->walkerCount($round)]);
    }

    /**
     * A sign-up locks the round first and its walkers after that. A deactivation that takes them the other way around
     * makes the two wait for each other, and the database then ends one with an error.
     */
    #[Test]
    public function a_member_deactivated_while_a_round_of_theirs_is_locked_waits_without_holding_its_walkers(): void
    {
        $admin = $this->member(Role::Admin);
        $walker = $this->walker();
        $owner = $this->walker();
        // On a table of a few rows the database reads the rounds first, whatever the query leaves open.
        for ($i = 0; $i < self::ENOUGH_ROUNDS_TO_USE_AN_INDEX; ++$i) {
            $this->round($owner, maximumWalkers: 3);
        }
        $round = $this->round($owner, maximumWalkers: 3);
        $this->signUp($round, $walker);
        $this->startAfresh();
        $this->connection->fetchAllAssociative('ANALYZE TABLE round, participation');

        $this->connection->beginTransaction();
        $this->numberOf('SELECT COUNT(*) FROM round WHERE id = ? FOR UPDATE', $round);
        $outcome = $this->whileHoldingTheLock(
            'deactivate',
            $walker,
            $admin,
            beforeCommit: fn(): int => $this->numberOf('SELECT COUNT(*) FROM participation WHERE round_id = ? FOR UPDATE', $round),
        );

        $this->assertSame(['done', 1], [$outcome, $this->walkerCount($round)]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function actionsOfACoordinatorOnARoundOfOthers(): iterable
    {
        yield 'signing a member up' => ['sign-up-other'];
        yield 'removing a walker' => ['remove-other'];
        yield 'changing it' => ['change-other'];
        yield 'deleting it' => ['delete-other'];
    }

    #[DataProvider('actionsOfACoordinatorOnARoundOfOthers')]
    #[Test]
    public function a_coordinator_who_is_losing_the_role_leaves_a_round_of_others_as_it_is(string $action): void
    {
        $admin = $this->member(Role::Admin);
        $coordinator = $this->member(Role::Coordinator);
        $walker = $this->walker();
        $round = $this->round($walker, maximumWalkers: 4);

        $this->connection->beginTransaction();
        $this->asAdmin($admin, fn() => ($this->handlers->changeRoles)(new ChangeMemberRoles($coordinator->toRfc4122(), ['walker'])));
        $outcome = $this->whileHoldingTheLock($action, $round, $coordinator, 'sign-up-other' === $action ? $admin : $walker);

        $this->assertSame(
            ['AccessDenied', 1, 0],
            [$outcome, $this->walkerCount($round), $this->numberOf('SELECT COUNT(*) FROM round WHERE id = ? AND start_note IS NOT NULL', $round)],
        );
    }

    #[Test]
    public function a_coordinator_who_is_losing_the_role_adds_no_comment_to_a_round_of_others(): void
    {
        $admin = $this->member(Role::Admin);
        $coordinator = $this->member(Role::Coordinator);
        $round = $this->round($this->walker(), maximumWalkers: 4);

        $this->connection->beginTransaction();
        $this->asAdmin($admin, fn() => ($this->handlers->changeRoles)(new ChangeMemberRoles($coordinator->toRfc4122(), ['walker'])));
        $outcome = $this->whileHoldingTheLock('comment-other', $round, $coordinator);

        $this->assertSame(
            ['AccessDenied', 0],
            [$outcome, $this->numberOf('SELECT COUNT(*) FROM round_comment WHERE round_id = ?', $round)],
        );
    }

    #[Test]
    public function a_coordinator_who_is_losing_the_role_reports_no_round_of_others(): void
    {
        $admin = $this->member(Role::Admin);
        $coordinator = $this->member(Role::Coordinator);
        $round = $this->walkedRound($this->walker());
        $result = $this->outcome();

        $this->connection->beginTransaction();
        $this->asAdmin($admin, fn() => ($this->handlers->changeRoles)(new ChangeMemberRoles($coordinator->toRfc4122(), ['walker'])));
        $outcome = $this->whileHoldingTheLock('report-other', $round, $coordinator, $result);

        $this->assertSame(
            ['AccessDenied', 0],
            [$outcome, $this->numberOf('SELECT COUNT(*) FROM round_report WHERE round_id = ?', $round)],
        );
    }

    #[Test]
    public function two_claims_of_the_buddy_mail_of_one_day_at_once_leave_one(): void
    {
        $member = $this->walker();

        $this->connection->beginTransaction();
        $claimed = $this->handlers->buddyMailDays->claim(LocalDay::of(new DateTimeImmutable(RoundKernel::BUDDY_MAIL_AT)));
        $outcome = $this->whileHoldingTheLock('claim-buddy-mail-day', $member, $member);

        $this->assertSame([true, 'taken'], [$claimed, $outcome]);
    }

    /**
     * A second call would send every subscriber the same mail twice.
     */
    #[Test]
    public function two_runs_at_once_make_the_buddy_call_of_a_round_once(): void
    {
        $walker = $this->walker();
        $round = $this->roundDueForTheBuddyMail($walker);

        $this->connection->beginTransaction();
        $this->handlers->runAs->system(Channel::Console, fn() => ($this->handlers->notifyBuddyNeeded)(new NotifyBuddyNeeded()));
        $outcome = $this->whileHoldingTheLock('call-buddies', $walker, $walker);

        $this->assertSame(
            ['done', 1],
            [$outcome, $this->numberOf("SELECT COUNT(*) FROM audit_entry WHERE action = 'round.buddy_call_sent' AND subject_id = ?", $round)],
        );
    }

    #[Test]
    public function two_runs_at_once_remind_a_walker_once(): void
    {
        $walker = $this->walker();
        $round = $this->round($walker, maximumWalkers: 3, startsAt: self::A_DAY_AFTER_THE_REMINDERS, createdAt: '2026-11-10T09:00:00+00:00');

        $this->connection->beginTransaction();
        $this->handlers->runAs->system(Channel::Console, fn() => ($this->handlers->sendReminders)(new SendReminders()));
        $outcome = $this->whileHoldingTheLock('send-reminders', $walker, $walker);

        $this->assertSame(
            ['done', 1],
            [$outcome, $this->numberOf("SELECT COUNT(*) FROM audit_entry WHERE action = 'participation.reminded' AND subject_id = ?", $round)],
        );
    }

    /**
     * Without the lock the mail would name a round that is gone. The deletion is a statement of its own, as the round
     * is due for the fixed clock of the mail and started long ago for the handlers.
     */
    #[Test]
    public function a_round_deleted_while_the_buddy_call_starts_gets_no_call(): void
    {
        $walker = $this->walker();
        $round = $this->roundDueForTheBuddyMail($walker);

        $this->connection->beginTransaction();
        $this->connection->executeStatement('DELETE FROM round WHERE id = ?', [$round->toBinary()]);
        $outcome = $this->whileHoldingTheLock('call-buddies', $walker, $walker);

        $this->assertSame(
            ['done', 0],
            [$outcome, $this->numberOf("SELECT COUNT(*) FROM audit_entry WHERE action = 'round.buddy_call_sent' AND subject_id = ?", $round)],
        );
    }

    private function rounds(): RoundRepository
    {
        $rounds = self::getContainer()->get(RoundRepository::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(RoundRepository::class, $rounds);

        return $rounds;
    }

    private function roundDueForTheBuddyMail(Uuid $walker): Uuid
    {
        return $this->round($walker, maximumWalkers: 3, startsAt: '2026-11-20T21:00:00+00:00', createdAt: '2026-11-10T09:00:00+00:00');
    }
}
