<?php

declare(strict_types=1);

namespace App\Maintenance\UseCase\GetApiDescription;

final readonly class GetApiDescriptionOutput
{
    /**
     * @param string $json the OpenAPI description
     */
    public function __construct(
        public string $json,
    ) {
    }
}
