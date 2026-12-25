<?php

declare(strict_types=1);

namespace App\Tools\Lit;

interface Fetcher
{
    /**
     * @throws \RuntimeException when the answer is no success
     */
    public function get(string $url): string;
}
