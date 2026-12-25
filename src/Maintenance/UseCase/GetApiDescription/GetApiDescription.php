<?php

declare(strict_types=1);

namespace App\Maintenance\UseCase\GetApiDescription;

final readonly class GetApiDescription
{
    /**
     * @param string|null $serverUrl where the app runs, when that is a folder below the root of its host
     */
    public function __construct(
        public ?string $serverUrl = null,
    ) {
    }
}
