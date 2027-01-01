<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Fake;

use App\Patrol\Domain\Catalogue\MeetingPoint;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundRepository;
use App\Patrol\Domain\Round\WalkerRoundQuery;
use App\Shared\Domain\NotFound;
use DateTimeImmutable;
use Override;
use Symfony\Component\Uid\Uuid;

final class InMemoryRoundRepository implements RoundRepository
{
    /** @var array<string, Round> */
    private array $rounds = [];

    #[Override]
    public function get(Uuid $id): Round
    {
        return $this->rounds[$id->toRfc4122()] ?? throw NotFound::forId('round', $id);
    }

    #[Override]
    public function getMany(array $ids): array
    {
        $wanted = \array_map(static fn(Uuid $id): string => $id->toRfc4122(), $ids);

        return \array_values(\array_intersect_key($this->rounds, \array_flip($wanted)));
    }

    /**
     * The fake holds no locks: the database tests prove the locking.
     */
    #[Override]
    public function getForUpdate(Uuid $id): Round
    {
        return $this->get($id);
    }

    #[Override]
    public function between(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return $this->sortedWhere(static fn(Round $round): bool => $round->startsAt() >= $from && $round->startsAt() < $to);
    }

    #[Override]
    public function betweenForUpdate(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return $this->between($from, $to);
    }

    #[Override]
    public function upcoming(DateTimeImmutable $now): array
    {
        return $this->sortedWhere(static fn(Round $round): bool => !$round->hasStarted($now));
    }

    /** Without locks, so the hour that picks which rounds to lock has no effect. */
    #[Override]
    public function upcomingForBuddyCallForUpdate(int $mailHour, DateTimeImmutable $now): array
    {
        return $this->upcoming($now);
    }

    #[Override]
    public function countUpcomingAt(MeetingPoint $meetingPoint, DateTimeImmutable $now): int
    {
        return \count($this->sortedWhere(static fn(Round $round): bool => !$round->hasStarted($now) && $round->meetingPoint() === $meetingPoint));
    }

    #[Override]
    public function add(Round $round): void
    {
        $this->rounds[$round->id()->toRfc4122()] = $round;
    }

    #[Override]
    public function remove(Round $round): void
    {
        unset($this->rounds[$round->id()->toRfc4122()]);
    }

    #[Override]
    public function upcomingWithWalkerForUpdate(Uuid $memberId, DateTimeImmutable $now): array
    {
        return \array_values(\array_filter(
            $this->rounds,
            static fn(Round $round): bool => !$round->hasStarted($now) && $round->isSignedUp($memberId),
        ));
    }

    #[Override]
    public function withWalker(Uuid $memberId): array
    {
        return $this->sortedWhere(static fn(Round $round): bool => $round->isSignedUp($memberId));
    }

    #[Override]
    public function forWalker(WalkerRoundQuery $query): array
    {
        $rounds = $this->sortedWhere(new WalkerRoundMatch($query));

        return \array_slice($query->newestFirst ? \array_reverse($rounds) : $rounds, 0, $query->limit);
    }

    public function has(Round $round): bool
    {
        return \array_key_exists($round->id()->toRfc4122(), $this->rounds);
    }

    /**
     * @return list<Round>
     */
    public function all(): array
    {
        return \array_values($this->rounds);
    }

    /**
     * @param callable(Round): bool $matches
     *
     * @return list<Round>
     */
    private function sortedWhere(callable $matches): array
    {
        $found = [];
        foreach ($this->rounds as $round) {
            if (!$matches($round)) {
                continue;
            }

            $found[] = $round;
        }

        \usort($found, static fn(Round $a, Round $b): int => $a->startsAt() <=> $b->startsAt());

        return $found;
    }
}
