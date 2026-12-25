<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

/**
 * A round a buddy call went out for, with the number of members who read of it for the first time.
 */
final readonly class CalledRound
{
    public function __construct(
        public Round $round,
        public int $recipients,
    ) {
    }
}
