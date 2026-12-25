<?php

declare(strict_types=1);

namespace App\Maintenance\Domain;

interface ApiDescription
{
    /**
     * @return string the OpenAPI description as JSON, without the address of this installation
     */
    public function json(): string;
}
