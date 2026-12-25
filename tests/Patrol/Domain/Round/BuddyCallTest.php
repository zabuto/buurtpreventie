<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Domain\Round;

use App\Patrol\Domain\Round\BuddyCall;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\StaffingRule;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * When the mail on open rounds first names a round that seeks a buddy. Unless stated otherwise, the mail goes out at
 * 9:00 and the round starts on 20 November 2026 at 22:00 in Europe/Amsterdam, 8:00 and 21:00 in UTC.
 */
final class BuddyCallTest extends TestCase
{
    private const int NINE = 9;

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function creationMoments(): iterable
    {
        yield 'ten days ahead: five days before' => ['2026-11-10T09:00:00+00:00', '2026-11-15T08:00:00+00:00'];
        yield 'at the mail of five days before: three days before' => ['2026-11-15T08:00:00+00:00', '2026-11-17T08:00:00+00:00'];
        yield 'five minutes after the mail of five days before: three days before' => ['2026-11-15T08:05:00+00:00', '2026-11-17T08:00:00+00:00'];
        yield 'after the mail of three days before: one day before' => ['2026-11-17T21:00:00+00:00', '2026-11-19T08:00:00+00:00'];
        yield 'after the mail of the day before: the day itself' => ['2026-11-19T21:00:00+00:00', '2026-11-20T08:00:00+00:00'];
    }

    #[DataProvider('creationMoments')]
    #[Test]
    public function it_waits_for_the_first_mail_of_five_three_one_or_no_days_before_the_start_after_the_creation(string $createdAt, string $expectedDue): void
    {
        $round = $this->round(RoundFixture::STARTS_AT, $createdAt);

        $this->assertSame($expectedDue, BuddyCall::dueAt($round, self::NINE)?->format(\DATE_ATOM));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function roundsWithoutAMailInBetween(): iterable
    {
        yield 'planned after the mail of the day itself' => ['2026-11-20T21:00:00+00:00', '2026-11-20T08:05:00+00:00'];
        yield 'planned the evening before a start at half past eight' => ['2026-11-20T07:30:00+00:00', '2026-11-19T21:00:00+00:00'];
        yield 'planned the evening before a start at nine' => ['2026-11-20T08:00:00+00:00', '2026-11-19T21:00:00+00:00'];
    }

    /**
     * Nobody should feel pressed to join a round planned at the last moment, so only the app shows it.
     */
    #[DataProvider('roundsWithoutAMailInBetween')]
    #[Test]
    public function it_never_calls_for_a_round_without_a_mail_between_its_creation_and_its_start(string $startsAt, string $createdAt): void
    {
        $round = $this->round($startsAt, $createdAt);

        $this->assertNull(BuddyCall::dueAt($round, self::NINE));
        $this->assertFalse(BuddyCall::isNeeded($round, self::NINE, new DateTimeImmutable($startsAt)->modify('-1 minute')));
    }

    #[Test]
    public function it_follows_the_hour_the_association_set(): void
    {
        $round = $this->round(RoundFixture::STARTS_AT, RoundFixture::CREATED_AT);

        $this->assertSame('2026-11-15T19:00:00+00:00', BuddyCall::dueAt($round, 20)?->format(\DATE_ATOM));
    }

    /**
     * Five days before 27 October 2026 is 22 October, in summer time: 9:00 is 7:00 in UTC, not 8:00.
     */
    #[Test]
    public function it_keeps_the_local_hour_across_a_clock_change(): void
    {
        $round = $this->round('2026-10-27T21:00:00+00:00', '2026-10-01T09:00:00+00:00');

        $this->assertSame('2026-10-22T07:00:00+00:00', BuddyCall::dueAt($round, self::NINE)?->format(\DATE_ATOM));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function momentsAroundTheDueTime(): iterable
    {
        yield 'a minute before it is due' => ['2026-11-15T07:59:00+00:00', false];
        yield 'when due' => ['2026-11-15T08:00:00+00:00', true];
        yield 'at the start' => [RoundFixture::AT_START, false];
    }

    #[DataProvider('momentsAroundTheDueTime')]
    #[Test]
    public function it_needs_a_buddy_call_from_the_due_time_until_the_start(string $now, bool $expected): void
    {
        $round = $this->round(RoundFixture::STARTS_AT, RoundFixture::CREATED_AT);

        $this->assertSame($expected, BuddyCall::isNeeded($round, self::NINE, new DateTimeImmutable($now)));
    }

    #[Test]
    public function it_needs_no_buddy_call_once_staffed(): void
    {
        $round = $this->round(RoundFixture::STARTS_AT, RoundFixture::CREATED_AT);

        $round->signUp(Uuid::v7(), new DateTimeImmutable(RoundFixture::CREATED_AT));

        $this->assertFalse(BuddyCall::isNeeded($round, self::NINE, new DateTimeImmutable('2026-11-16T12:00:00+00:00')));
    }

    #[Test]
    public function it_calls_for_a_buddy_once(): void
    {
        $round = $this->round(RoundFixture::STARTS_AT, RoundFixture::CREATED_AT);
        $buddy = Uuid::v7();
        $round->markBuddyCallSent(new DateTimeImmutable('2026-11-15T08:00:00+00:00'));
        $round->signUp($buddy, new DateTimeImmutable('2026-11-16T09:00:00+00:00'));

        $round->withdraw($buddy, new DateTimeImmutable('2026-11-16T10:00:00+00:00'));

        $this->assertFalse(BuddyCall::isNeeded($round, self::NINE, new DateTimeImmutable('2026-11-17T08:00:00+00:00')));
    }

    private function round(string $startsAt, string $createdAt): Round
    {
        return Round::plan(
            new RoundStart(new DateTimeImmutable($startsAt)),
            Uuid::v7(),
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            new DateTimeImmutable($createdAt),
        );
    }
}
