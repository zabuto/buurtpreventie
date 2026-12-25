<?php

declare(strict_types=1);

namespace App\Audit\Domain;

use App\Shared\Domain\Actor;
use App\Shared\Domain\Role;

/**
 * The audit log is append-only: apart from pruning old entries, the one change is part of erasing a member, which wipes
 * the member's name and the changed fields about them. A coordinator reads the history of a round, the admin the log.
 */
final readonly class AuditPolicy
{
    public function mayEraseActorName(Actor $actor): bool
    {
        return $actor->hasRole(Role::Admin);
    }

    /**
     * Who planned, joined, left, reported on or commented on a round: what a coordinator needs to arrange rounds.
     */
    public function mayViewRoundHistory(Actor $actor): bool
    {
        return $actor->hasRole(Role::Coordinator);
    }

    /**
     * The whole log, with filters and as CSV, for accountability and to find out what happened after a breach.
     */
    public function mayViewLog(Actor $actor): bool
    {
        return $actor->hasRole(Role::Admin);
    }
}
