<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Fake;

use App\Patrol\Domain\Round\BuddyMailings;
use App\Shared\Domain\LocalDay;
use DateTimeImmutable;
use Override;
use Symfony\Component\Uid\Uuid;

final class InMemoryBuddyMailings implements BuddyMailings
{
    /** @var array<string, DateTimeImmutable> */
    private array $lastSentAt = [];

    /** @var list<string> the members in the order they were claimed */
    public private(set) array $claimed = [];

    #[Override]
    public function lastSentAt(array $memberIds): array
    {
        return \array_intersect_key($this->lastSentAt, \array_flip(\array_map(static fn(Uuid $id): string => $id->toRfc4122(), $memberIds)));
    }

    #[Override]
    public function claim(Uuid $memberId, DateTimeImmutable $now): bool
    {
        $id = $memberId->toRfc4122();
        $last = $this->lastSentAt[$id] ?? null;
        if (null !== $last && $last >= LocalDay::of($now)->startsAt()) {
            return false;
        }

        $this->lastSentAt[$id] = $now;
        $this->claimed[] = $id;

        return true;
    }

    #[Override]
    public function forget(Uuid $memberId): void
    {
        unset($this->lastSentAt[$memberId->toRfc4122()]);
    }
}
