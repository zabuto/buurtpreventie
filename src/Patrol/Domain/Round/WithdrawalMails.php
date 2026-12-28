<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use Symfony\Component\Uid\Uuid;

interface WithdrawalMails
{
    /**
     * Takes one of the turns to mail the others that this walker withdrew from this round. It limits the mail only: a
     * walker can always withdraw.
     *
     * @return bool whether a turn was free
     */
    public function claim(Uuid $roundId, Uuid $walkerId): bool;
}
