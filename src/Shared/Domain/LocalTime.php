<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use DateTimeImmutable;
use DateTimeZone;

/**
 * The clock the walkers live by. Instants are stored in UTC; dayparts, calendar days and everything a walker reads
 * follow this time zone, whatever the time zone of the server.
 */
final readonly class LocalTime
{
    public const string ZONE = 'Europe/Amsterdam';

    /**
     * What an input asks of a moment on top of its format, which also takes notations that the constructor of
     * DateTimeImmutable refuses, such as +1:60. In UTC the years 0 and 9999 can turn into one that a DATETIME column
     * cannot hold. Text that is no moment at all fits, so that only the check of the format reports it.
     */
    public const string USABLE_MOMENT = '/^(?!0000|9999)(?:\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:Z|[+-](?:[01]\d|2[0-3]):?[0-5]\d)\z|(?!\d+-\d+-\d+T))/';

    public static function of(DateTimeImmutable $instant): DateTimeImmutable
    {
        return $instant->setTimezone(new DateTimeZone(self::ZONE));
    }

    /**
     * An instant as the API and MCP give it: ISO 8601 with the offset of this time zone.
     *
     * @return ($instant is null ? null : string)
     */
    public static function iso(?DateTimeImmutable $instant): ?string
    {
        return null === $instant ? null : self::of($instant)->format(\DATE_ATOM);
    }
}
