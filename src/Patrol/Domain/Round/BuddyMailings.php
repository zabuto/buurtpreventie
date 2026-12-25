<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

interface BuddyMailings
{
    /**
     * @param list<Uuid> $memberIds
     *
     * @return array<string, DateTimeImmutable> by RFC 4122 id; a member who never got a mail is missing
     */
    public function lastSentAt(array $memberIds): array;

    /**
     * Takes the one mail of the local calendar day for the member. Two runs at once wait for each other here, so claim
     * several members in the order of their ids.
     *
     * @return bool whether the member had none on that day
     */
    public function claim(Uuid $memberId, DateTimeImmutable $now): bool;

    public function forget(Uuid $memberId): void;
}
