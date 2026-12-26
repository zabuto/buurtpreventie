<?php

declare(strict_types=1);

namespace App\Settings\UseCase\GetPublicConfig;

final readonly class GetPublicConfig
{
    public function __construct(
        /** The language for a standard text of the app, `nl` or `en`; null for that of the association. */
        public ?string $language = null,
    ) {
    }
}
