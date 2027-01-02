<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Domain\Statistics;

use App\Patrol\Domain\Round\InvalidPeriod;
use App\Patrol\Domain\Statistics\StatisticsPeriod;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StatisticsPeriodTest extends TestCase
{
    #[Test]
    public function it_takes_a_calendar_year_in_local_time(): void
    {
        $period = StatisticsPeriod::between(new DateTimeImmutable('2028-01-01T00:00:00+01:00'), new DateTimeImmutable('2029-01-01T00:00:00+01:00'));

        $this->assertSame('2029-01-01T00:00:00+01:00', $period->to->format(\DATE_ATOM));
    }

    /**
     * The clocks go back on 31 October 2027 and not on 31 October 2028, so this leap year lasts 366 days and an hour.
     */
    #[Test]
    public function it_takes_a_year_that_starts_on_the_day_the_clocks_go_back(): void
    {
        $period = StatisticsPeriod::between(new DateTimeImmutable('2027-10-31T00:00:00+02:00'), new DateTimeImmutable('2028-10-31T00:00:00+01:00'));

        $this->assertSame('2028-10-31T00:00:00+01:00', $period->to->format(\DATE_ATOM));
    }

    #[Test]
    public function it_refuses_a_period_of_more_than_366_days(): void
    {
        $this->expectException(InvalidPeriod::class);

        StatisticsPeriod::between(new DateTimeImmutable('2026-01-01T00:00:00+01:00'), new DateTimeImmutable('2027-01-02T00:00:01+01:00'));
    }

    #[Test]
    public function it_refuses_a_period_that_does_not_end_after_its_start(): void
    {
        $this->expectException(InvalidPeriod::class);

        StatisticsPeriod::between(new DateTimeImmutable('2026-11-01T00:00:00+01:00'), new DateTimeImmutable('2026-11-01T00:00:00+01:00'));
    }

    #[Test]
    public function it_compares_with_the_month_before_for_a_month(): void
    {
        $october = StatisticsPeriod::between(new DateTimeImmutable('2026-10-01T00:00:00+02:00'), new DateTimeImmutable('2026-11-01T00:00:00+01:00'));

        $previous = $october->previous();

        $this->assertSame(['2026-09-01T00:00:00+02:00', '2026-10-01T00:00:00+02:00'], [$previous->from->format(\DATE_ATOM), $previous->to->format(\DATE_ATOM)]);
    }

    #[Test]
    public function it_compares_with_as_many_months_before_for_months_around_new_year(): void
    {
        $winter = StatisticsPeriod::between(new DateTimeImmutable('2026-12-01T00:00:00+01:00'), new DateTimeImmutable('2027-03-01T00:00:00+01:00'));

        $previous = $winter->previous();

        $this->assertSame(['2026-09-01T00:00:00+02:00', '2026-12-01T00:00:00+01:00'], [$previous->from->format(\DATE_ATOM), $previous->to->format(\DATE_ATOM)]);
    }

    #[Test]
    public function it_compares_with_an_equally_long_period_right_before_otherwise(): void
    {
        $week = StatisticsPeriod::between(new DateTimeImmutable('2026-11-16T00:00:00+01:00'), new DateTimeImmutable('2026-11-23T00:00:00+01:00'));

        $previous = $week->previous();

        $this->assertSame(['2026-11-09T00:00:00+01:00', '2026-11-16T00:00:00+01:00'], [$previous->from->format(\DATE_ATOM), $previous->to->format(\DATE_ATOM)]);
    }

    /**
     * The clocks go back on Sunday 31 October 2027, so this week lasts an hour longer than the one before.
     */
    #[Test]
    public function it_compares_a_week_in_which_the_clocks_change_with_the_week_before(): void
    {
        $week = StatisticsPeriod::between(new DateTimeImmutable('2027-10-25T00:00:00+02:00'), new DateTimeImmutable('2027-11-01T00:00:00+01:00'));

        $previous = $week->previous();

        $this->assertSame(['2027-10-18T00:00:00+02:00', '2027-10-25T00:00:00+02:00'], [$previous->from->format(\DATE_ATOM), $previous->to->format(\DATE_ATOM)]);
    }

    #[Test]
    public function it_compares_the_longest_period_with_as_many_days_before(): void
    {
        $year = StatisticsPeriod::between(new DateTimeImmutable('2027-10-31T00:00:00+02:00'), new DateTimeImmutable('2028-10-31T00:00:00+01:00'));

        $previous = $year->previous();

        $this->assertSame(['2026-10-30T00:00:00+01:00', '2027-10-31T00:00:00+02:00'], [$previous->from->format(\DATE_ATOM), $previous->to->format(\DATE_ATOM)]);
    }

    #[Test]
    public function it_compares_part_of_a_day_with_as_many_hours_before(): void
    {
        $morning = StatisticsPeriod::between(new DateTimeImmutable('2026-11-16T00:00:00+01:00'), new DateTimeImmutable('2026-11-17T12:30:15+01:00'));

        $previous = $morning->previous();

        $this->assertSame(['2026-11-14T11:29:45+01:00', '2026-11-16T00:00:00+01:00'], [$previous->from->format(\DATE_ATOM), $previous->to->format(\DATE_ATOM)]);
    }

    /**
     * The clocks skip from 02:00 to 03:00 on 28 March 2027, so the hour before 03:00 starts at 01:00.
     */
    #[Test]
    public function it_compares_the_hour_after_the_clocks_go_forward_with_the_hour_before(): void
    {
        $hour = StatisticsPeriod::between(new DateTimeImmutable('2027-03-28T03:00:00+02:00'), new DateTimeImmutable('2027-03-28T04:00:00+02:00'));

        $previous = $hour->previous();

        $this->assertSame(['2027-03-28T01:00:00+01:00', '2027-03-28T03:00:00+02:00'], [$previous->from->format(\DATE_ATOM), $previous->to->format(\DATE_ATOM)]);
    }

    /**
     * On 25 October 2026 the hour from 02:00 comes twice, and this year starts in the second one.
     */
    #[Test]
    public function it_compares_a_year_that_starts_in_the_repeated_hour_with_as_many_days_before(): void
    {
        $year = StatisticsPeriod::between(new DateTimeImmutable('2026-10-25T02:00:00+01:00'), new DateTimeImmutable('2027-10-26T02:00:00+02:00'));

        $previous = $year->previous();

        $this->assertSame(['2025-10-24T02:00:00+02:00', '2026-10-25T02:00:00+01:00'], [$previous->from->format(\DATE_ATOM), $previous->to->format(\DATE_ATOM)]);
    }

    /**
     * 366 days after the start is 02:19 on 31 March 2024, a time that the clocks skip, so the year may end an hour later.
     */
    #[Test]
    public function it_compares_a_year_that_ends_after_the_hour_the_clocks_skip_with_as_many_days_before(): void
    {
        $year = StatisticsPeriod::between(new DateTimeImmutable('2023-03-31T02:19:39+02:00'), new DateTimeImmutable('2024-03-31T03:19:39+02:00'));

        $previous = $year->previous();

        $this->assertSame(['2022-03-30T01:19:39+02:00', '2023-03-31T02:19:39+02:00'], [$previous->from->format(\DATE_ATOM), $previous->to->format(\DATE_ATOM)]);
    }
}
