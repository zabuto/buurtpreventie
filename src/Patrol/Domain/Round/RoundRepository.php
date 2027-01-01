<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Patrol\Domain\Catalogue\MeetingPoint;
use App\Shared\Domain\NotFound;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

interface RoundRepository
{
    /**
     * @throws NotFound
     */
    public function get(Uuid $id): Round;

    /**
     * @param list<Uuid> $ids
     *
     * @return list<Round> in no particular order; an unknown id is missing
     */
    public function getMany(array $ids): array;

    /**
     * Locks the round and its walkers for writing until the running transaction ends, and reads the walkers with
     * that locking read. Call it before any plain read in the transaction: InnoDB fixes the snapshot of a plain read
     * at the first one, and a walker who signed up meanwhile would go uncounted.
     *
     * @throws NotFound
     */
    public function getForUpdate(Uuid $id): Round;

    /**
     * @return list<Round> starting from $from up to, not including, $to, by start
     */
    public function between(DateTimeImmutable $from, DateTimeImmutable $to): array;

    /**
     * Like between(), with the rounds locked for writing until the running transaction ends and read as they stand, so
     * a change or a deletion waits and a second run at the same moment sees what the first one did.
     *
     * @return list<Round>
     */
    public function betweenForUpdate(DateTimeImmutable $from, DateTimeImmutable $to): array;

    /**
     * @return list<Round> the rounds that have not started, by start
     */
    public function upcoming(DateTimeImmutable $now): array;

    /**
     * Like upcoming(), with every round whose buddy call goes out now locked for writing until the running
     * transaction ends and read as it stands, so a sign-up or a deletion waits for the call.
     *
     * @param int $mailHour the hour of the daily mail on the local clock
     *
     * @return list<Round>
     */
    public function upcomingForBuddyCallForUpdate(int $mailHour, DateTimeImmutable $now): array;

    public function countUpcomingAt(MeetingPoint $meetingPoint, DateTimeImmutable $now): int;

    /**
     * Stores the round when the running transaction commits.
     */
    public function add(Round $round): void;

    public function remove(Round $round): void;

    /**
     * The rounds that have not started with this member signed up, locked for writing until the running transaction
     * ends, so a sign-up or withdrawal of another walker waits instead of counting the walkers wrongly.
     *
     * @return list<Round>
     */
    public function upcomingWithWalkerForUpdate(Uuid $memberId, DateTimeImmutable $now): array;

    /**
     * @return list<Round> every round the member is signed up for, past and upcoming, by start
     */
    public function withWalker(Uuid $memberId): array;

    /**
     * @return list<Round> the rounds of the walker that match the query, by start, at most its limit
     */
    public function forWalker(WalkerRoundQuery $query): array;
}
