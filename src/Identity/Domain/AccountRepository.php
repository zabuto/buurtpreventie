<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use Symfony\Component\Uid\Uuid;

interface AccountRepository
{
    public function ofMember(Uuid $memberId): ?Account;

    /**
     * Read afresh and locked for writing until the running transaction ends, so a change never lands on an account
     * another request changed meanwhile.
     */
    public function ofMemberForUpdate(Uuid $memberId): ?Account;

    /**
     * Stores the account when the running transaction commits.
     */
    public function add(Account $account): void;

    /**
     * Removes the account of the member, if there is one, when the running transaction commits.
     */
    public function removeOf(Uuid $memberId): void;
}
