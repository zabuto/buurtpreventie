<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\LocalDay;

interface BuddyMailDays
{
    /**
     * Takes the one turn of the day for the mail on open rounds. Two runs at once wait for each other here, until the
     * running transaction of the first one ends.
     *
     * @return bool whether the turn was still free
     */
    public function claim(LocalDay $day): bool;
}
