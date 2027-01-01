<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Statistics;

use App\Patrol\Domain\Round\InvalidPeriod;
use App\Shared\Domain\LocalTime;
use DateTimeImmutable;

/**
 * The period the statistics count rounds in, by start, at most a year.
 */
final readonly class StatisticsPeriod
{
    /**
     * A leap year, counted in days on the local clock: a day on which the clocks change lasts 23 or 25 hours.
     */
    private const int MAXIMUM_DAYS = 366;

    /**
     * @throws InvalidPeriod for a period that does not end after its start or lasts longer than a year
     */
    public function __construct(
        public DateTimeImmutable $from,
        public DateTimeImmutable $to,
    ) {
        if ($to <= $from) {
            throw new InvalidPeriod(\sprintf('The period from %s does not end after its start.', $from->format(\DATE_ATOM)));
        }

        if (self::onTheClock($to) > self::onTheClock(LocalTime::of($from)->modify(\sprintf('+%d days', self::MAXIMUM_DAYS)))) {
            throw new InvalidPeriod(\sprintf('The period from %s lasts longer than %d days.', $from->format(\DATE_ATOM), self::MAXIMUM_DAYS));
        }
    }

    /**
     * The period to compare with: whole local months compare with as many months before, so October compares with
     * all of September; any other period with one of as many days right before it. Days count on the local clock, so the
     * week in which the clocks change compares with the whole week before. A period within a day counts in seconds: an
     * hour counted on the clock can fall in the one the clocks skip.
     */
    public function previous(): self
    {
        $months = self::wholeMonths($this->from, $this->to);
        if (null !== $months) {
            return new self(LocalTime::of($this->from)->modify(\sprintf('-%d months', $months)), $this->from);
        }

        $from = LocalTime::of($this->from);
        $length = $from->diff(LocalTime::of($this->to));
        if (0 === $length->days) {
            return new self($from->setTimestamp((2 * $from->getTimestamp()) - $this->to->getTimestamp()), $this->from);
        }

        return new self(
            $from->modify(\sprintf('-%d days -%d hours -%d minutes -%d seconds', (int) $length->days, $length->h, $length->i, $length->s)),
            $this->from,
        );
    }

    /**
     * The time a local clock shows, in seconds. It is the same for two instants in the hour that comes twice.
     */
    private static function onTheClock(DateTimeImmutable $instant): int
    {
        $local = LocalTime::of($instant);

        return $local->getTimestamp() + $local->getOffset();
    }

    private static function wholeMonths(DateTimeImmutable $from, DateTimeImmutable $to): ?int
    {
        $localFrom = LocalTime::of($from);
        $localTo = LocalTime::of($to);
        if ('01 00:00:00' !== $localFrom->format('d H:i:s') || '01 00:00:00' !== $localTo->format('d H:i:s')) {
            return null;
        }

        return (((int) $localTo->format('Y') - (int) $localFrom->format('Y')) * 12) + (int) $localTo->format('n') - (int) $localFrom->format('n');
    }
}
