<?php

declare(strict_types=1);

namespace App\Identity\Domain;

interface SecretGenerator
{
    /**
     * A new secret that nobody can guess, for an API token, to hand out once.
     */
    public function newApiTokenSecret(): string;

    /**
     * A new secret for an invitation link, to hand out once.
     */
    public function newInvitationSecret(): string;
}
