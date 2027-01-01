<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use Symfony\Component\Uid\Uuid;

/**
 * The member who performs the current action, as the database has them now. The voters decide on the roles the request
 * came in with, and an admin can take one away, or deactivate the member, while the action waits for a lock.
 */
interface ActingMember
{
    /**
     * Refuses the action unless the member still has every role they act with, which stays so until the running
     * transaction ends. The system acts without a member and passes.
     *
     * Call it before locking a round: members come first, in the order of their ids, so two members who act on each
     * other take turns.
     *
     * @param Uuid|null $subject another member the action is about, locked along
     *
     * @throws AccessDenied
     */
    public function ensureKeepsRolesUntilCommit(string $action, ?Uuid $subject = null): void;
}
