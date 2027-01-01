<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence\Concurrency;

use App\Patrol\UseCase\ArchiveMeetingPoint\ArchiveMeetingPoint;
use App\Patrol\UseCase\ChangeRound\ChangeRound;
use App\Patrol\UseCase\CreateRound\CreateRound;
use App\Patrol\UseCase\CreateRound\CreateRoundOutput;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Uid\Uuid;

/**
 * Without the lock on the meeting point, a round is planned at a point that is archived at the same moment.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentMeetingPointTest extends RoundRaceTestCase
{
    #[Test]
    public function a_round_planned_while_its_meeting_point_is_archived_is_refused(): void
    {
        $walker = $this->walker();
        $meetingPoint = $this->meetingPoint();

        $this->connection->beginTransaction();
        $this->asAdmin(Uuid::v7(), fn() => ($this->handlers->archiveMeetingPoint)(new ArchiveMeetingPoint($meetingPoint->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('plan', $meetingPoint, $walker);

        $this->assertSame(['MeetingPointArchived', 0], [$outcome, $this->roundsAt($meetingPoint)]);
    }

    #[Test]
    public function a_meeting_point_archived_while_a_round_is_planned_there_stays(): void
    {
        $walker = $this->walker();
        $meetingPoint = $this->meetingPoint();

        $this->connection->beginTransaction();
        $this->asWalker($walker, fn(): CreateRoundOutput => ($this->handlers->create)(
            new CreateRound(new DateTimeImmutable('+1 day')->format(\DATE_ATOM), meetingPointId: $meetingPoint->toRfc4122()),
        ));
        $outcome = $this->whileHoldingTheLock('archive-meeting-point', $meetingPoint, Uuid::v7());

        $this->assertSame(['MeetingPointInUse', 1], [$outcome, $this->roundsAt($meetingPoint)]);
    }

    #[Test]
    public function a_meeting_point_archived_while_a_round_moves_there_stays(): void
    {
        $walker = $this->walker();
        $meetingPoint = $this->meetingPoint();
        $round = $this->round($walker, maximumWalkers: 3);

        $this->connection->beginTransaction();
        $this->asWalker($walker, fn() => ($this->handlers->change)(new ChangeRound($round->toRfc4122(), meetingPointId: $meetingPoint->toRfc4122())));
        $outcome = $this->whileHoldingTheLock('archive-meeting-point', $meetingPoint, Uuid::v7());

        $this->assertSame(['MeetingPointInUse', 1], [$outcome, $this->roundsAt($meetingPoint)]);
    }

    /**
     * The round that moves is the newest, so its lock covers the place where the walker of a new round is stored.
     */
    #[Test]
    public function a_round_that_moves_to_a_meeting_point_while_another_is_planned_there_succeeds_with_it(): void
    {
        $walker = $this->walker();
        $planner = $this->walker();
        $meetingPoint = $this->meetingPoint();
        $round = $this->round($walker, maximumWalkers: 3);

        $this->connection->beginTransaction();
        $this->connection->fetchOne('SELECT id FROM meeting_point WHERE id = ? FOR UPDATE', [$meetingPoint->toBinary()]);
        $outcome = $this->whileHoldingTheLock('move', $round, $walker, $meetingPoint, fn() => $this->asWalker(
            $planner,
            fn(): CreateRoundOutput => ($this->handlers->create)(
                new CreateRound(new DateTimeImmutable('+1 day')->format(\DATE_ATOM), meetingPointId: $meetingPoint->toRfc4122()),
            ),
        ));

        $this->assertSame(['done', 2], [$outcome, $this->roundsAt($meetingPoint)]);
    }

    private function roundsAt(Uuid $meetingPoint): int
    {
        return $this->numberOf('SELECT COUNT(*) FROM round WHERE meeting_point_id = ?', $meetingPoint);
    }
}
