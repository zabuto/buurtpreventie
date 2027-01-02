<?php

declare(strict_types=1);

namespace App\Tests\Patrol\UseCase\ChangeRound;

use App\Patrol\Domain\Catalogue\MeetingPoint;
use App\Patrol\Domain\Catalogue\MeetingPointArchived;
use App\Patrol\Domain\Round\Reminders;
use App\Patrol\Domain\Round\Round;
use App\Patrol\UseCase\ChangeRound\ChangeRound;
use App\Patrol\UseCase\ChangeRound\ChangeRoundHandler;
use App\Settings\Domain\Setting;
use App\Settings\UseCase\GetReminderLeadTime\GetReminderLeadTimeHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\Actor;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Notification;
use App\Shared\Domain\Role;
use App\Tests\Patrol\Domain\Round\RoundFixture;
use App\Tests\Patrol\Fake\InMemoryMeetingPointRepository;
use App\Tests\Patrol\Fake\InMemoryRoundRepository;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Shared\Fake\FakeActingMember;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\FixedExecutionContext;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use App\Tests\Shared\Fake\RecordingNotifier;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

/**
 * The round of RoundFixture starts on 20 November 2026 at 21:00 in UTC; the clock reads 15 November.
 */
final class ChangeRoundHandlerTest extends TestCase
{
    private const string NOW = '2026-11-15T12:00:00+00:00';
    private const string SAME_START = '2026-11-20T22:00:00+01:00';

    private InMemoryRoundRepository $rounds;
    private InMemoryMeetingPointRepository $meetingPoints;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private FakeActingMember $actingMember;
    private RecordingNotifier $notifier;
    private InMemorySettingRepository $settings;
    private Round $round;

    #[Override]
    protected function setUp(): void
    {
        $this->rounds = new InMemoryRoundRepository();
        $this->meetingPoints = new InMemoryMeetingPointRepository();
        $this->transaction = new ImmediateTransaction();
        $this->actingMember = FakeActingMember::keepingTheirRoles();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->notifier = new RecordingNotifier();
        $this->settings = new InMemorySettingRepository();
        $this->round = RoundFixture::withWalkers(Uuid::v7(), 1);
        $this->rounds->add($this->round);
    }

    #[Test]
    public function it_moves_the_round_to_its_new_start_and_meeting_point(): void
    {
        $meetingPoint = $this->meetingPoint('Speeltuin');

        $this->handler()(new ChangeRound($this->round->id()->toRfc4122(), '2026-11-21T23:00:00+01:00', $meetingPoint->id()->toRfc4122(), 'Bij het hek'));

        $this->assertSame(
            ['2026-11-21T22:00:00+00:00', $meetingPoint, 'Bij het hek'],
            [$this->round->startsAt()->format(\DATE_ATOM), $this->round->meetingPoint(), $this->round->startNote()],
        );
    }

    #[Test]
    public function it_asks_whether_the_actor_may_change_the_round(): void
    {
        $authorization = FakeAuthorization::granting();

        $this->handler($authorization)(new ChangeRound($this->round->id()->toRfc4122(), self::SAME_START));

        $this->assertSame([['round.change', $this->round]], $authorization->asked);
    }

    #[Test]
    public function it_records_only_the_fields_that_changed(): void
    {
        $meetingPoint = $this->meetingPoint('Speeltuin');

        $this->handler()(new ChangeRound($this->round->id()->toRfc4122(), self::SAME_START, $meetingPoint->id()->toRfc4122()));

        $this->assertEquals(
            [
                new AuditedAction('round.changed', 'round', $this->round->id(), [
                    'meetingPoint' => ['old' => null, 'new' => $meetingPoint->id()->toRfc4122()],
                ]),
            ],
            $this->auditTrail->recorded,
        );
    }

    #[Test]
    public function it_keeps_the_start_meeting_point_and_note_left_out(): void
    {
        $meetingPoint = $this->meetingPoint('Speeltuin');
        $this->handler()(new ChangeRound($this->round->id()->toRfc4122(), self::SAME_START, $meetingPoint->id()->toRfc4122(), 'Bij het hek'));

        $this->handler()(new ChangeRound($this->round->id()->toRfc4122()));

        $this->assertSame(
            [RoundFixture::STARTS_AT, $meetingPoint, 'Bij het hek'],
            [$this->round->startsAt()->format(\DATE_ATOM), $this->round->meetingPoint(), $this->round->startNote()],
        );
    }

    #[Test]
    public function it_clears_the_meeting_point_and_note_given_as_null(): void
    {
        $meetingPoint = $this->meetingPoint('Speeltuin');
        $this->handler()(new ChangeRound($this->round->id()->toRfc4122(), self::SAME_START, $meetingPoint->id()->toRfc4122(), 'Bij het hek'));

        $this->handler()(new ChangeRound($this->round->id()->toRfc4122(), meetingPointId: null, startNote: null));

        $this->assertSame([null, null], [$this->round->meetingPoint(), $this->round->startNote()]);
    }

    #[Test]
    public function it_records_nothing_when_nothing_changed(): void
    {
        $this->handler()(new ChangeRound($this->round->id()->toRfc4122(), self::SAME_START));

        $this->assertSame([], $this->auditTrail->recorded);
    }

    #[Test]
    public function it_refuses_to_move_to_an_archived_meeting_point(): void
    {
        $meetingPoint = $this->meetingPoint('Speeltuin');
        $meetingPoint->archive();

        $this->expectExceptionObject(MeetingPointArchived::forItem($meetingPoint->id()));

        $this->handler()(new ChangeRound($this->round->id()->toRfc4122(), self::SAME_START, $meetingPoint->id()->toRfc4122()));
    }

    /**
     * Archiving a meeting point keeps it on the rounds that use it, so those rounds stay changeable.
     */
    #[Test]
    public function it_keeps_the_archived_meeting_point_the_round_already_has(): void
    {
        $meetingPoint = $this->meetingPoint('Speeltuin');
        $this->handler()(new ChangeRound($this->round->id()->toRfc4122(), self::SAME_START, $meetingPoint->id()->toRfc4122()));
        $meetingPoint->archive();

        $this->handler()(new ChangeRound($this->round->id()->toRfc4122(), '2026-11-21T22:00:00+01:00', $meetingPoint->id()->toRfc4122()));

        $this->assertSame($meetingPoint, $this->round->meetingPoint());
    }

    #[Test]
    public function it_changes_nothing_when_access_is_denied(): void
    {
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)(new ChangeRound($this->round->id()->toRfc4122(), '2026-11-21T22:00:00+01:00'));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['round.change', $this->round]], $authorization->asked);
        $this->assertSame([RoundFixture::STARTS_AT, []], [$this->round->startsAt()->format(\DATE_ATOM), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_changes_nothing_once_the_acting_member_lost_a_role(): void
    {
        $this->actingMember = FakeActingMember::losingARole();

        $refusal = null;
        try {
            $this->handler()(new ChangeRound($this->round->id()->toRfc4122(), '2026-11-21T22:00:00+01:00'));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['round.change', null]], $this->actingMember->asked);
        $this->assertSame([RoundFixture::STARTS_AT, []], [$this->round->startsAt()->format(\DATE_ATOM), $this->auditTrail->recorded]);
    }

    /**
     * Whoever gets the reminder later reads the change there. One who signs up after the day of the reminder gets none,
     * so one reminder is enough to tell everybody but the member who changed the round.
     */
    #[Test]
    public function it_tells_the_other_walkers_of_a_new_start_once_the_reminder_went_out(): void
    {
        [$owner, $reminded, $late] = [Uuid::v7(), Uuid::v7(), Uuid::v7()];
        $round = $this->roundOf($owner, $reminded, $late);
        $round->markReminded($reminded, new DateTimeImmutable(self::NOW));

        $this->handler(actor: $owner)(new ChangeRound($round->id()->toRfc4122(), '2026-11-21T23:00:00+01:00'));

        $parameters = ['roundId' => $round->id()->toRfc4122(), 'previousStartsAt' => RoundFixture::STARTS_AT];
        $this->assertEquals(
            [new Notification($reminded, 'round.changed', $parameters), new Notification($late, 'round.changed', $parameters)],
            $this->notifier->sent,
        );
    }

    #[Test]
    public function it_tells_the_walkers_of_a_new_meeting_point_once_the_reminder_went_out(): void
    {
        $walker = Uuid::v7();
        $round = $this->roundOf($walker);
        $round->markReminded($walker, new DateTimeImmutable(self::NOW));

        $this->handler()(new ChangeRound($round->id()->toRfc4122(), meetingPointId: $this->meetingPoint('Speeltuin')->id()->toRfc4122()));

        $this->assertSame(['round.changed'], \array_column($this->notifier->sent, 'type'));
    }

    #[Test]
    public function it_tells_nobody_of_a_new_time_on_the_same_day_before_the_reminder_went_out(): void
    {
        $round = $this->roundOf(Uuid::v7(), Uuid::v7());

        $this->handler()(new ChangeRound($round->id()->toRfc4122(), '2026-11-20T20:00:00+01:00'));

        $this->assertSame([], $this->notifier->sent);
    }

    /**
     * The round was to start on 20 November at 22:00 on the local clock and the reminder goes out two days ahead. The one
     * for 21 November goes out the day before that start. The one for 22 November goes out on the day itself, maybe later
     * than the start, so a walker would wait at the meeting point for nobody.
     */
    #[DataProvider('newStartsAroundTheOldOne')]
    #[Test]
    public function it_tells_the_walkers_of_a_postponed_round_whose_reminder_may_come_after_the_old_start(string $newStart, int $mails): void
    {
        $this->settings->add(Setting::of('patrol.reminder_days_ahead', '2'));
        $round = $this->roundOf(Uuid::v7());

        $this->handler()(new ChangeRound($round->id()->toRfc4122(), $newStart));

        $this->assertCount($mails, $this->notifier->sent);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function newStartsAroundTheOldOne(): iterable
    {
        yield 'its reminders go out the day before, at the end of the local day' => ['2026-11-21T23:30:00+01:00', 0];
        yield 'its reminders go out on the day of the old start, at the start of the local day' => ['2026-11-22T00:30:00+01:00', 1];
        yield 'its reminders go out a week later' => ['2026-11-29T22:00:00+01:00', 1];
    }

    /**
     * It is 15 November and the reminder goes out two days ahead: the one for 17 November may have gone out, so its
     * walkers cannot count on it. The one for 18 November is to come and tells the new start.
     */
    #[DataProvider('newStartsAroundTheDayOfTheReminder')]
    #[Test]
    public function it_tells_the_walkers_of_a_new_start_the_reminder_may_miss(string $newStart, int $mails): void
    {
        $this->settings->add(Setting::of('patrol.reminder_days_ahead', '2'));
        $round = $this->roundOf(Uuid::v7());

        $this->handler()(new ChangeRound($round->id()->toRfc4122(), $newStart));

        $this->assertCount($mails, $this->notifier->sent);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function newStartsAroundTheDayOfTheReminder(): iterable
    {
        yield 'its reminders went out yesterday' => ['2026-11-16T20:00:00+01:00', 1];
        yield 'its reminders go out today, at the end of the local day' => ['2026-11-17T23:30:00+01:00', 1];
        yield 'its reminders go out tomorrow, at the start of the local day' => ['2026-11-18T00:30:00+01:00', 0];
    }

    /**
     * A round planned after its reminders went out has none, also when it stays on its day.
     */
    #[Test]
    public function it_tells_the_walkers_of_a_new_meeting_point_when_the_round_missed_its_reminder(): void
    {
        $this->settings->add(Setting::of('patrol.reminder_days_ahead', '6'));
        $round = $this->roundOf(Uuid::v7());

        $this->handler()(new ChangeRound($round->id()->toRfc4122(), meetingPointId: $this->meetingPoint('Speeltuin')->id()->toRfc4122()));

        $this->assertSame(['round.changed'], \array_column($this->notifier->sent, 'type'));
    }

    /**
     * A mail never holds the note, so one about it would tell the walkers nothing.
     */
    #[Test]
    public function it_tells_nobody_of_a_change_of_the_note_only(): void
    {
        $walker = Uuid::v7();
        $round = $this->roundOf($walker);
        $round->markReminded($walker, new DateTimeImmutable(self::NOW));

        $this->handler()(new ChangeRound($round->id()->toRfc4122(), self::SAME_START, startNote: 'Bij het hek'));

        $this->assertSame([[], ['round.changed']], [$this->notifier->sent, \array_column($this->auditTrail->recorded, 'action')]);
    }

    private function roundOf(Uuid $owner, Uuid ...$others): Round
    {
        $round = RoundFixture::withWalkers($owner, 1);
        foreach ($others as $minute => $other) {
            $round->signUp($other, new DateTimeImmutable(\sprintf('2026-11-11T09:%02d:00+00:00', $minute)));
        }
        $this->rounds->add($round);

        return $round;
    }

    private function meetingPoint(string $name): MeetingPoint
    {
        $meetingPoint = MeetingPoint::create($name);
        $this->meetingPoints->add($meetingPoint);

        return $meetingPoint;
    }

    private function handler(?FakeAuthorization $authorization = null, ?Uuid $actor = null): ChangeRoundHandler
    {
        return new ChangeRoundHandler(
            $this->rounds,
            $this->meetingPoints,
            new Reminders(),
            $authorization ?? FakeAuthorization::granting(),
            $this->auditTrail,
            $this->notifier,
            $this->transaction,
            new MockClock(self::NOW),
            new FixedExecutionContext(new Actor($actor ?? Uuid::v7(), [Role::Coordinator])),
            new GetReminderLeadTimeHandler($this->settings),
            $this->actingMember,
        );
    }
}
