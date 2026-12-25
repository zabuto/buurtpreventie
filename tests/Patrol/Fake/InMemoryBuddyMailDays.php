<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Fake;

use App\Patrol\Domain\Round\BuddyMailDays;
use App\Shared\Domain\LocalDay;
use Override;

final class InMemoryBuddyMailDays implements BuddyMailDays
{
    /** @var array<string, true> */
    private array $claimed = [];

    #[Override]
    public function claim(LocalDay $day): bool
    {
        if (\array_key_exists($day->date(), $this->claimed)) {
            return false;
        }

        $this->claimed[$day->date()] = true;

        return true;
    }
}
