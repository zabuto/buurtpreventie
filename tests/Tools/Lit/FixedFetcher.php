<?php

declare(strict_types=1);

namespace App\Tests\Tools\Lit;

use App\Tools\Lit\Fetcher;
use RuntimeException;

/**
 * Answers a fixed body per URL; any other URL cannot be reached.
 */
final readonly class FixedFetcher implements Fetcher
{
    /**
     * @param array<string, string> $bodies
     */
    public function __construct(
        private array $bodies,
    ) {
    }

    public function get(string $url): string
    {
        return $this->bodies[$url] ?? throw new RuntimeException($url . ' could not be fetched.');
    }
}
