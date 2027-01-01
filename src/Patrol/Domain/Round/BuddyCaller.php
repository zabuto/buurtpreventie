<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\Notification;
use App\Shared\Domain\Notifier;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

/**
 * Mails the active walkers who want it which rounds seek a buddy: one mail with every round called so far that they do
 * not walk, and only when one of them is new. The caller holds the rounds locked
 * (RoundRepository::upcomingForBuddyCallForUpdate()).
 */
final readonly class BuddyCaller
{
    public function __construct(
        private MemberDirectory $members,
        private Notifier $notifier,
    ) {
    }

    /**
     * @param list<Round> $rounds
     * @param int $mailHour the hour of the daily mail on the local clock
     *
     * @return list<CalledRound> the rounds whose call was made
     */
    public function call(array $rounds, int $mailHour, DateTimeImmutable $now): array
    {
        $new = \array_values(\array_filter($rounds, static fn(Round $round): bool => BuddyCall::isNeeded($round, $mailHour, $now)));
        if ([] === $new) {
            return [];
        }

        foreach ($new as $round) {
            $round->markBuddyCallSent($now);
        }
        $calledSoFar = \array_values(\array_filter($rounds, static fn(Round $round): bool => BuddyCall::isOpen($round, $now)));

        $recipients = [];
        foreach ($this->members->openRoundSubscribers() as $memberId) {
            if ([] === self::toJoin($new, $memberId)) {
                continue;
            }

            $this->notifier->send(new Notification($memberId, 'round.buddy_needed', ['roundIds' => RoundIdList::of(self::toJoin($calledSoFar, $memberId))]));
            $recipients[] = $memberId;
        }

        return \array_map(static fn(Round $round): CalledRound => self::called($round, $recipients), $new);
    }

    /**
     * @param list<Round> $rounds
     *
     * @return list<Round> the rounds the member does not walk
     */
    private static function toJoin(array $rounds, Uuid $memberId): array
    {
        return \array_values(\array_filter($rounds, static fn(Round $round): bool => !$round->isSignedUp($memberId)));
    }

    /**
     * @param list<Uuid> $recipients everyone who got a mail
     */
    private static function called(Round $round, array $recipients): CalledRound
    {
        return new CalledRound($round, \count(\array_filter($recipients, static fn(Uuid $memberId): bool => !$round->isSignedUp($memberId))));
    }
}
