<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\LocalDay;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

/**
 * The rounds that seek a buddy at one moment: those whose call is due and those called before.
 */
final readonly class OpenCalls
{
    /**
     * @param list<Round> $due
     * @param list<Round> $rounds the due ones included
     */
    private function __construct(
        public array $due,
        public array $rounds,
    ) {
    }

    /**
     * The first call due on a day takes the later ones along, as a member gets no second mail that day.
     *
     * @param list<Round> $rounds
     */
    public static function among(array $rounds, DateTimeImmutable $now): self
    {
        $isDue = \array_any($rounds, static fn(Round $round): bool => BuddyCall::isNeeded($round, $now));
        $due = $isDue ? \array_filter($rounds, static fn(Round $round): bool => BuddyCall::isNeededToday($round, $now)) : [];
        $open = \array_filter(
            $rounds,
            static fn(Round $round): bool => \in_array($round, $due, strict: true) || BuddyCall::isOpen($round, $now),
        );

        return new self(\array_values($due), \array_values($open));
    }

    /**
     * @return list<Round> the rounds the member does not walk
     */
    public function toJoinFor(Uuid $memberId): array
    {
        return \array_values(\array_filter($this->rounds, static fn(Round $round): bool => !$round->isSignedUp($memberId)));
    }

    /**
     * @return list<Round> the rounds to join that are due, or were called after the mail the member got that day
     */
    public function newTo(Uuid $memberId, ?DateTimeImmutable $lastSentAt): array
    {
        return \array_values(\array_filter(
            $this->toJoinFor($memberId),
            fn(Round $round): bool => \in_array($round, $this->due, strict: true) || self::missed($round, $lastSentAt),
        ));
    }

    private static function missed(Round $round, ?DateTimeImmutable $lastSentAt): bool
    {
        $calledAt = $round->buddyCallSentAt();

        return null !== $calledAt && null !== $lastSentAt && $calledAt > $lastSentAt && LocalDay::of($lastSentAt)->contains($calledAt);
    }
}
