<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\LocalDay;
use App\Shared\Domain\LocalTime;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

/**
 * Decides who gets a reminder: each active walker once per local calendar day, for every round of that day they
 * have not been reminded of. Membership knows who is active, so the caller passes those members in.
 */
final readonly class Reminders
{
    /**
     * Whether a walker may not hear of a change to the round in time from its reminders. The day on which they go out may
     * have begun: on that day itself nobody can tell whether they have gone out, so a walker may hear of the round twice
     * rather than not at all. Or they may go out only after the start the walker knows: they go out at some time on their
     * day, so a start on that day may still come before them.
     */
    public function mayMissChangeOf(Round $round, DateTimeImmutable $previousStart, int $daysAhead, DateTimeImmutable $now): bool
    {
        $reminderDay = LocalDay::of($round->startsAt())->daysBefore($daysAhead);

        return $reminderDay->startsAt() <= $now || $previousStart < $reminderDay->endsAt();
    }

    /**
     * @param iterable<Round> $rounds
     * @param list<Uuid> $activeMemberIds
     *
     * @return list<Reminder> in the order of the rounds
     */
    public function due(iterable $rounds, array $activeMemberIds): array
    {
        $active = \array_map(static fn(Uuid $memberId): string => $memberId->toRfc4122(), $activeMemberIds);

        /** @var array<string, array{memberId: Uuid, rounds: list<Round>}> $due */
        $due = [];
        foreach ($rounds as $round) {
            foreach ($round->participationsToRemind() as $participation) {
                $memberId = $participation->memberId();
                if (!\in_array($memberId->toRfc4122(), $active, strict: true)) {
                    continue;
                }

                $key = $memberId->toRfc4122() . '|' . LocalTime::of($round->startsAt())->format('Y-m-d');
                $due[$key] ??= ['memberId' => $memberId, 'rounds' => []];
                $due[$key]['rounds'][] = $round;
            }
        }

        return \array_values(\array_map(static fn(array $reminder): Reminder => new Reminder(...$reminder), $due));
    }
}
