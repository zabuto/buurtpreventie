<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use RuntimeException;
use SensitiveParameter;

/**
 * The GitHub API counts requests without a token per address, and a runner of GitHub shares its address with others. The
 * token goes to that API only, never to the other hosts the files come from.
 */
final readonly class HttpFetcher implements Fetcher
{
    private const string TOKEN_ORIGIN = 'https://api.github.com/';

    public function __construct(
        private float $timeoutSeconds,
        #[SensitiveParameter]
        private ?string $token = null,
    ) {
    }

    public function get(string $url): string
    {
        $context = \stream_context_create(['http' => $this->optionsFor($url)]);
        // Without a network PHP raises a warning; the exception below carries the failure instead.
        \set_error_handler(static fn(): bool => true);
        try {
            $body = \file_get_contents($url, false, $context);
        } finally {
            \restore_error_handler();
        }

        $status = \http_get_last_response_headers()[0] ?? 'no answer';
        if (false === $body || 1 !== \preg_match('#^HTTP/\S+ 200#', $status)) {
            throw new RuntimeException(\sprintf('%s could not be fetched: %s.', $url, $status));
        }

        return $body;
    }

    /**
     * No redirect is followed with a token, as PHP repeats the header at the address the redirect names.
     *
     * @return array{header: list<string>, timeout: float, ignore_errors: true, follow_location: 0|1}
     */
    public function optionsFor(string $url): array
    {
        $withToken = null !== $this->token && '' !== $this->token && \str_starts_with($url, self::TOKEN_ORIGIN);

        return [
            'header' => ['User-Agent: vendor-lit', ...($withToken ? ['Authorization: Bearer ' . $this->token] : [])],
            'timeout' => $this->timeoutSeconds,
            'ignore_errors' => true,
            'follow_location' => $withToken ? 0 : 1,
        ];
    }
}
