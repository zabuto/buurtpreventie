<?php

declare(strict_types=1);

namespace App\Settings\UseCase\GetOpenRoundsMailHour;

final readonly class GetOpenRoundsMailHourOutput
{
    /**
     * @param int $hour 7 to 20, a whole hour on the local clock
     */
    public function __construct(
        public int $hour,
    ) {
    }
}
