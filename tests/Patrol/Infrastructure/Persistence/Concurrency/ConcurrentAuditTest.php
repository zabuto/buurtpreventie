<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence\Concurrency;

use App\Patrol\UseCase\AddRoundComment\AddRoundComment;
use App\Patrol\UseCase\AddRoundComment\AddRoundCommentOutput;
use App\Patrol\UseCase\ArchiveMeetingPoint\ArchiveMeetingPoint;
use App\Patrol\UseCase\ArchiveOutcome\ArchiveOutcome;
use App\Patrol\UseCase\ChangeMeetingPoint\ChangeMeetingPoint;
use App\Patrol\UseCase\ChangeOutcome\ChangeOutcome;
use App\Patrol\UseCase\DeleteRoundComment\DeleteRoundComment;
use App\Patrol\UseCase\DeleteRoundReport\DeleteRoundReport;
use App\Patrol\UseCase\ReportRoundResult\ReportRoundResult;
use App\Patrol\UseCase\ReportRoundResult\ReportRoundResultOutput;
use App\Patrol\UseCase\RestoreMeetingPoint\RestoreMeetingPoint;
use App\Patrol\UseCase\RestoreOutcome\RestoreOutcome;
use App\Shared\Domain\Role;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Uid\Uuid;

/**
 * Two people who do the same thing at the same moment: the audit log holds what changed, so the second one, who changes
 * nothing, leaves no entry, and a second new name is recorded against the name it replaces.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentAuditTest extends RoundRaceTestCase
{
    #[Test]
    public function a_comment_deleted_by_two_people_at_once_is_recorded_once(): void
    {
        $coordinator = $this->member(Role::Coordinator);
        $walker = $this->walker();
        $round = $this->round($walker, maximumWalkers: 3);
        $this->asWalker($walker, fn(): AddRoundCommentOutput => ($this->handlers->comment)(new AddRoundComment($round->toRfc4122(), 'Lantern broken')));
        $comment = $this->idOf('SELECT id FROM round_comment WHERE round_id = ?', $round);
        $this->startAfresh();

        $this->connection->beginTransaction();
        $this->asCoordinator($coordinator, fn() => ($this->handlers->deleteComment)(new DeleteRoundComment($comment->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('delete-comment', $comment, $coordinator);

        $this->assertSame(['NotFound', 1], [$outcome, $this->entries('comment.deleted', $round)]);
    }

    #[Test]
    public function a_report_deleted_by_two_people_at_once_is_recorded_once(): void
    {
        $coordinator = $this->member(Role::Coordinator);
        $walker = $this->walker();
        $round = $this->walkedRound($walker);
        $this->asWalker($walker, fn(): ReportRoundResultOutput => ($this->handlers->report)(
            new ReportRoundResult($round->toRfc4122(), $this->outcome()->toRfc4122()),
        ));
        $report = $this->idOf('SELECT id FROM round_report WHERE round_id = ?', $round);
        $this->startAfresh();

        $this->connection->beginTransaction();
        $this->asCoordinator($coordinator, fn() => ($this->handlers->deleteReport)(new DeleteRoundReport($report->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('delete-report', $report, $coordinator);

        $this->assertSame(['NotFound', 1], [$outcome, $this->entries('report.deleted', $round)]);
    }

    #[Test]
    public function an_outcome_archived_by_two_people_at_once_is_recorded_once(): void
    {
        $item = $this->outcome();
        $this->startAfresh();

        $this->connection->beginTransaction();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->archiveOutcome)(new ArchiveOutcome($item->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('archive-outcome', $item, Uuid::v7());

        $this->assertSame(['done', 1], [$outcome, $this->entries('outcome.archived', $item)]);
    }

    #[Test]
    public function an_outcome_restored_by_two_people_at_once_is_recorded_once(): void
    {
        $item = $this->outcome();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->archiveOutcome)(new ArchiveOutcome($item->toRfc4122())));
        $this->startAfresh();

        $this->connection->beginTransaction();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->restoreOutcome)(new RestoreOutcome($item->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('restore-outcome', $item, Uuid::v7());

        $this->assertSame(['done', 1], [$outcome, $this->entries('outcome.restored', $item)]);
    }

    #[Test]
    public function a_meeting_point_restored_by_two_people_at_once_is_recorded_once(): void
    {
        $item = $this->meetingPoint();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->archiveMeetingPoint)(new ArchiveMeetingPoint($item->toRfc4122())));
        $this->startAfresh();

        $this->connection->beginTransaction();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->restoreMeetingPoint)(new RestoreMeetingPoint($item->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('restore-meeting-point', $item, Uuid::v7());

        $this->assertSame(['done', 1], [$outcome, $this->entries('meeting_point.restored', $item)]);
    }

    #[Test]
    public function an_outcome_renamed_by_two_people_at_once_is_recorded_with_the_name_it_replaces(): void
    {
        $item = $this->outcome();
        $first = 'First ' . $item->toBase58();
        $this->startAfresh();

        $this->connection->beginTransaction();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->changeOutcome)(new ChangeOutcome($item->toRfc4122(), $first)));
        $outcome = $this->whileHoldingTheLock('rename-outcome', $item, Uuid::v7());

        $this->assertSame(['done', 1], [$outcome, $this->entriesReplacing($first, $item)]);
    }

    #[Test]
    public function a_meeting_point_renamed_by_two_people_at_once_is_recorded_with_the_name_it_replaces(): void
    {
        $item = $this->meetingPoint();
        $first = 'First ' . $item->toBase58();
        $this->startAfresh();

        $this->connection->beginTransaction();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->changeMeetingPoint)(new ChangeMeetingPoint($item->toRfc4122(), $first)));
        $outcome = $this->whileHoldingTheLock('rename-meeting-point', $item, Uuid::v7());

        $this->assertSame(['done', 1], [$outcome, $this->entriesReplacing($first, $item)]);
    }

    private function idOf(string $query, Uuid $round): Uuid
    {
        $id = $this->connection->fetchOne($query, [$round->toBinary()]);
        $this->assertIsString($id);

        return Uuid::fromBinary($id);
    }

    private function entries(string $action, Uuid $subject): int
    {
        return $this->numberOf(\sprintf("SELECT COUNT(*) FROM audit_entry WHERE action = '%s' AND subject_id = ?", $action), $subject);
    }

    private function entriesReplacing(string $name, Uuid $subject): int
    {
        return $this->numberOf(\sprintf("SELECT COUNT(*) FROM audit_entry WHERE changes LIKE '%%\"old\":\"%s\"%%' AND subject_id = ?", $name), $subject);
    }
}
