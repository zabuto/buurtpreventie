<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Domain\Round;

use App\Patrol\Domain\Catalogue\MeetingPoint;
use App\Patrol\Domain\Round\Daypart;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundHasStarted;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\RoundStatus;
use App\Patrol\Domain\Round\StaffingRule;
use App\Patrol\Domain\Round\StartInPast;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Status, start and staffing of a round. Every round starts on 20 November 2026 at 22:00 in Europe/Amsterdam, 21:00 in UTC.
 */
final class RoundTest extends TestCase
{
    private Uuid $firstWalker;

    #[Override]
    protected function setUp(): void
    {
        $this->firstWalker = Uuid::v7();
    }

    #[Test]
    public function it_signs_up_the_first_walker_of_a_new_round(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 1);

        $participation = $round->participationOf($this->firstWalker);

        $this->assertSame(1, $round->walkerCount());
        $this->assertNotNull($participation);
        $this->assertEquals(new DateTimeImmutable(RoundFixture::CREATED_AT), $participation->joinedAt());
        $this->assertNull($participation->onBehalfOf());
    }

    #[Test]
    public function it_records_who_created_the_round_on_behalf_of_its_first_walker(): void
    {
        $coordinator = Uuid::v7();

        $round = Round::plan(
            start: new RoundStart(new DateTimeImmutable(RoundFixture::STARTS_AT)),
            firstWalker: $this->firstWalker,
            staffingRule: new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            now: new DateTimeImmutable(RoundFixture::CREATED_AT),
            onBehalfOf: $coordinator,
        );

        $this->assertEquals($coordinator, $round->participationOf($this->firstWalker)?->onBehalfOf());
    }

    #[Test]
    public function it_is_owned_by_its_first_walker(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 3);

        $this->assertEquals($this->firstWalker, $round->ownerId());
    }

    #[Test]
    public function it_passes_the_ownership_to_the_walker_who_joined_next(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 1);
        $next = Uuid::v7();
        $round->signUp($next, new DateTimeImmutable('2026-11-12T09:00:00+00:00'));
        $round->signUp(Uuid::v7(), new DateTimeImmutable('2026-11-13T09:00:00+00:00'));

        $round->withdraw($this->firstWalker, new DateTimeImmutable(RoundFixture::BEFORE_START));

        $this->assertEquals($next, $round->ownerId());
    }

    #[Test]
    public function it_lists_its_walkers_earliest_joined_first(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 1);
        $later = Uuid::v7();
        $earlier = Uuid::v7();
        $round->signUp($later, new DateTimeImmutable('2026-11-13T09:00:00+00:00'));
        $round->signUp($earlier, new DateTimeImmutable('2026-11-12T09:00:00+00:00'));

        $this->assertEquals([$this->firstWalker, $earlier, $later], $round->walkerIds());
    }

    /**
     * @return iterable<string, array{int, RoundStatus}>
     */
    public static function walkerCountsBeforeTheStart(): iterable
    {
        yield 'one below the minimum' => [1, RoundStatus::SeekingBuddy];
        yield 'at the minimum' => [2, RoundStatus::Staffed];
    }

    #[DataProvider('walkerCountsBeforeTheStart')]
    #[Test]
    public function it_is_staffed_once_the_minimum_is_reached(int $walkers, RoundStatus $expected): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, $walkers);

        $this->assertSame($expected, $round->status(new DateTimeImmutable(RoundFixture::BEFORE_START)));
    }

    /**
     * @return iterable<string, array{string, RoundStatus}>
     */
    public static function momentsAroundTheStart(): iterable
    {
        yield 'a minute before the start' => [RoundFixture::BEFORE_START, RoundStatus::Staffed];
        yield 'at the start' => [RoundFixture::AT_START, RoundStatus::Walked];
    }

    #[DataProvider('momentsAroundTheStart')]
    #[Test]
    public function it_counts_as_walked_only_when_past_with_the_minimum(string $now, RoundStatus $expected): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 2);

        $this->assertSame($expected, $round->status(new DateTimeImmutable($now)));
    }

    #[Test]
    public function it_counts_a_past_round_below_the_minimum_as_not_walked(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 1);

        $this->assertSame(RoundStatus::NotWalked, $round->status(new DateTimeImmutable(RoundFixture::AT_START)));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function momentsInTokyo(): iterable
    {
        yield 'a minute before the start' => ['2026-11-21T05:59:00', false];
        yield 'at the start' => ['2026-11-21T06:00:00', true];
    }

    #[DataProvider('momentsInTokyo')]
    #[Test]
    public function it_starts_at_the_same_instant_in_every_time_zone(string $tokyoTime, bool $expected): void
    {
        $round = Round::plan(
            start: new RoundStart(new DateTimeImmutable('2026-11-20T22:00:00', new DateTimeZone('Europe/Amsterdam'))),
            firstWalker: $this->firstWalker,
            staffingRule: new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            now: new DateTimeImmutable(RoundFixture::CREATED_AT),
        );

        $started = $round->hasStarted(new DateTimeImmutable($tokyoTime, new DateTimeZone('Asia/Tokyo')));

        $this->assertSame($expected, $started);
    }

    #[Test]
    public function it_holds_the_start_in_utc(): void
    {
        $round = Round::plan(
            start: new RoundStart(new DateTimeImmutable('2026-11-20T22:00:00', new DateTimeZone('Europe/Amsterdam'))),
            firstWalker: $this->firstWalker,
            staffingRule: new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            now: new DateTimeImmutable(RoundFixture::CREATED_AT),
        );

        $this->assertSame(RoundFixture::STARTS_AT, $round->startsAt()->format(\DATE_ATOM));
    }

    #[Test]
    public function it_takes_its_daypart_from_the_local_start(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 1);

        $this->assertSame(Daypart::Evening, $round->daypart());
    }

    #[Test]
    public function it_keeps_the_staffing_rule_it_was_created_with(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 1, maximum: 3);

        $round->change(new RoundStart(new DateTimeImmutable('2026-11-21T21:00:00+00:00')), new DateTimeImmutable(RoundFixture::CREATED_AT));

        $this->assertEquals(new StaffingRule(minimumWalkers: 2, maximumWalkers: 3), $round->staffingRule());
    }

    #[Test]
    public function it_moves_to_a_new_start(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 1);

        $round->change(
            new RoundStart(new DateTimeImmutable('2026-11-21T22:00:00', new DateTimeZone('Europe/Amsterdam'))),
            new DateTimeImmutable(RoundFixture::CREATED_AT),
        );

        $this->assertSame('2026-11-21T21:00:00+00:00', $round->startsAt()->format(\DATE_ATOM));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function newStarts(): iterable
    {
        yield 'another day' => ['2026-11-21T22:00:00+01:00', false];
        yield 'after midnight, on the same UTC day' => ['2026-11-21T00:30:00+01:00', false];
        yield 'another time on the same day' => ['2026-11-20T23:30:00+01:00', true];
    }

    /**
     * The reminder names the day, and each walker gets one per round.
     */
    #[DataProvider('newStarts')]
    #[Test]
    public function it_has_its_walkers_reminded_for_another_day(string $newStart, bool $staysReminded): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 2);
        foreach ($round->participationsToRemind() as $participation) {
            $participation->markReminded(new DateTimeImmutable('2026-11-19T09:00:00+00:00'));
        }

        $round->change(new RoundStart(new DateTimeImmutable($newStart)), new DateTimeImmutable('2026-11-19T10:00:00+00:00'));

        $this->assertCount($staysReminded ? 0 : 2, $round->participationsToRemind());
    }

    #[Test]
    public function it_changes_its_meeting_point_and_start_note(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 1);
        $meetingPoint = MeetingPoint::create('Speeltuin');

        $round->change(new RoundStart($round->startsAt(), $meetingPoint, ' Bij het hek '), new DateTimeImmutable(RoundFixture::CREATED_AT));

        $this->assertSame([$meetingPoint, 'Bij het hek'], [$round->meetingPoint(), $round->startNote()]);
    }

    #[Test]
    public function it_stores_no_start_note_when_it_is_blank(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 1);

        $round->change(new RoundStart($round->startsAt(), note: '   '), new DateTimeImmutable(RoundFixture::CREATED_AT));

        $this->assertNull($round->startNote());
    }

    #[Test]
    public function it_refuses_to_plan_a_round_that_starts_at_or_before_the_moment_it_is_created(): void
    {
        $this->expectExceptionObject(StartInPast::at(new DateTimeImmutable(RoundFixture::CREATED_AT)));

        Round::plan(
            start: new RoundStart(new DateTimeImmutable(RoundFixture::CREATED_AT)),
            firstWalker: $this->firstWalker,
            staffingRule: new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            now: new DateTimeImmutable(RoundFixture::CREATED_AT),
        );
    }

    #[Test]
    public function it_plans_a_round_that_starts_a_second_after_it_is_created(): void
    {
        $round = Round::plan(
            start: new RoundStart(new DateTimeImmutable('2026-11-10T09:00:01+00:00')),
            firstWalker: $this->firstWalker,
            staffingRule: new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            now: new DateTimeImmutable(RoundFixture::CREATED_AT),
        );

        $this->assertSame('2026-11-10T09:00:01+00:00', $round->startsAt()->format(\DATE_ATOM));
    }

    #[Test]
    public function it_refuses_to_move_to_a_start_in_the_past(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 1);

        $this->expectExceptionObject(StartInPast::at(new DateTimeImmutable('2026-11-09T21:00:00+00:00')));

        $round->change(new RoundStart(new DateTimeImmutable('2026-11-09T21:00:00+00:00')), new DateTimeImmutable(RoundFixture::CREATED_AT));
    }

    /**
     * Who walked when is history from the start; moving the round would rewrite it.
     */
    #[Test]
    public function it_refuses_a_change_once_started(): void
    {
        $round = RoundFixture::withWalkers($this->firstWalker, 2);

        $this->expectExceptionObject(RoundHasStarted::forRound($round->id()));

        $round->change(new RoundStart(new DateTimeImmutable('2026-11-27T21:00:00+00:00')), new DateTimeImmutable(RoundFixture::AT_START));
    }
}
