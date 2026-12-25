<?php

declare(strict_types=1);

namespace App\Identity\UseCase\GetOwnAccount;

final readonly class GetOwnAccountOutput
{
    /**
     * @param string|null $lastLoginAt null when the member never logged in
     */
    public function __construct(
        public ?string $lastLoginAt,
    ) {
    }
}
