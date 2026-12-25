<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\LocalDay;
use DateTimeImmutable;

/**
 * When the daily mail on open rounds first names a round that seeks a buddy. Walkers first get time to sign up by
 * themselves, so a round waits for the first mail on 5, 3, 1 or 0 days before its start that falls after its creation.
 * A round without such a mail before its start gets no call: only the app shows it, so nobody feels pressed to join.
 */
final readonly class BuddyCall
{
    private const array LEAD_DAYS = [5, 3, 1, 0];

    /**
     * @param int $mailHour the hour of the daily mail on the local clock
     */
    public static function dueAt(Round $round, int $mailHour): ?DateTimeImmutable
    {
        $dayOfTheStart = LocalDay::of($round->startsAt());
        foreach (self::LEAD_DAYS as $leadDays) {
            $mailAt = $dayOfTheStart->daysBefore($leadDays)->at($mailHour);
            if ($mailAt > $round->createdAt() && $mailAt < $round->startsAt()) {
                return $mailAt;
            }
        }

        return null;
    }

    /**
     * Whether the call goes out at this moment: once per round, only when due, before the start, and while the round
     * seeks a buddy. A buddy who signs up and then withdraws causes no second call.
     */
    public static function isNeeded(Round $round, int $mailHour, DateTimeImmutable $now): bool
    {
        $dueAt = self::dueAt($round, $mailHour);

        return null !== $dueAt && $now >= $dueAt && null === $round->buddyCallSentAt() && RoundStatus::SeekingBuddy === $round->status($now);
    }

    /**
     * Whether the call went out and the round seeks a buddy all the same.
     */
    public static function isOpen(Round $round, DateTimeImmutable $now): bool
    {
        return null !== $round->buddyCallSentAt() && RoundStatus::SeekingBuddy === $round->status($now);
    }
}
