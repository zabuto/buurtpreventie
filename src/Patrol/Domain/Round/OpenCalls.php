<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\LocalDay;
use App\Shared\Domain\LocalTime;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

/**
 * The rounds that seek a buddy at one moment: those whose call goes out and those called before.
 */
final readonly class OpenCalls
{
    /** On the local clock: a mail for a call of an earlier day alone waits for the morning. */
    private const int CATCH_UP_FROM_HOUR = 9;

    /**
     * @param list<Round> $due
     * @param list<Round> $rounds the due ones included
     */
    private function __construct(
        public array $due,
        public array $rounds,
        private DateTimeImmutable $now,
    ) {
    }

    /**
     * The first call due on a day takes the later ones along, as a member gets no second mail that day.
     *
     * @param list<Round> $rounds
     */
    public static function at(DateTimeImmutable $now, array $rounds): self
    {
        $isDue = \array_any($rounds, static fn(Round $round): bool => BuddyCall::isNeeded($round, $now));

        return $isDue ? self::ofTheDay($now, $rounds) : self::with([], $now, $rounds);
    }

    /**
     * With every call due by the end of the local day, for a mail that goes out anyhow.
     *
     * @param list<Round> $rounds
     */
    public static function ofTheDay(DateTimeImmutable $now, array $rounds): self
    {
        $due = \array_filter($rounds, static fn(Round $round): bool => BuddyCall::isNeededToday($round, $now));

        return self::with(\array_values($due), $now, $rounds);
    }

    /**
     * @param list<Round> $due
     * @param list<Round> $rounds
     */
    private static function with(array $due, DateTimeImmutable $now, array $rounds): self
    {
        $open = \array_filter(
            $rounds,
            static fn(Round $round): bool => \in_array($round, $due, strict: true) || BuddyCall::isOpen($round, $now),
        );

        return new self($due, \array_values($open), $now);
    }

    /**
     * @return list<Round> the rounds the member does not walk
     */
    public function toJoinFor(Uuid $memberId): array
    {
        return \array_values(\array_filter($this->rounds, static fn(Round $round): bool => !$round->isSignedUp($memberId)));
    }

    /**
     * @return list<Round> the rounds to join that are due, or were called after the mail the member got on an earlier day
     */
    public function newTo(Uuid $memberId, ?DateTimeImmutable $lastSentAt): array
    {
        return \array_values(\array_filter(
            $this->toJoinFor($memberId),
            fn(Round $round): bool => \in_array($round, $this->due, strict: true) || $this->missed($round, $lastSentAt),
        ));
    }

    private function missed(Round $round, ?DateTimeImmutable $lastSentAt): bool
    {
        $calledAt = $round->buddyCallSentAt();
        if (null === $calledAt || null === $lastSentAt || $calledAt <= $lastSentAt) {
            return false;
        }

        $dayOfTheMail = LocalDay::of($lastSentAt);

        return $dayOfTheMail->contains($calledAt) && !$dayOfTheMail->contains($this->now) && $this->mayCatchUp();
    }

    private function mayCatchUp(): bool
    {
        return [] !== $this->due || (int) LocalTime::of($this->now)->format('G') >= self::CATCH_UP_FROM_HOUR;
    }
}
