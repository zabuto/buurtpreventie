<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

interface LoginChallengeRepository
{
    /**
     * Stores the challenge when the running transaction commits.
     */
    public function add(LoginChallenge $challenge): void;

    /**
     * Locked for writing until the running transaction ends, so two attempts at the same moment both count.
     */
    public function forUpdate(string $id): ?LoginChallenge;

    /**
     * @return list<LoginChallenge> the challenges of the member that still take a code
     */
    public function openOfMember(Uuid $memberId, DateTimeImmutable $now): array;

    /**
     * The member a challenge logs in with this code, read without a lock, so the member can be locked before the
     * challenge: the order in which everything that ends a code takes its locks.
     *
     * @return Uuid|null null for a wrong code, an unknown challenge or an address without a member
     */
    public function memberOpenedBy(string $id, string $codeHash): ?Uuid;

    /**
     * Removes every challenge of the member that takes no code any more when the running transaction commits.
     */
    public function removeEndedOf(Uuid $memberId, DateTimeImmutable $now): void;
}
