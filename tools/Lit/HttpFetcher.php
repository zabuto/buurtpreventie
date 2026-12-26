<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use RuntimeException;

/**
 * Sends no token: a run makes at most five requests, far below the limit of the GitHub API, and a token would reach
 * every host the files come from.
 */
final readonly class HttpFetcher implements Fetcher
{
    public function __construct(
        private float $timeoutSeconds,
    ) {
    }

    public function get(string $url): string
    {
        $context = \stream_context_create([
            'http' => [
                'header' => ['User-Agent: vendor-lit'],
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]);
        // Without a network PHP raises a warning; the exception below carries the failure instead.
        \set_error_handler(static fn(): bool => true);
        try {
            $body = \file_get_contents($url, false, $context);
        } finally {
            \restore_error_handler();
        }

        $status = \http_get_last_response_headers()[0] ?? '';
        if (false === $body || 1 !== \preg_match('#^HTTP/\S+ 200#', $status)) {
            throw new RuntimeException($url . ' could not be fetched.');
        }

        return $body;
    }
}
