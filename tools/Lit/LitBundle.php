<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use RuntimeException;

/**
 * The commits of lit/dist are unsigned, so the bundle counts only when a second source serves the same bytes.
 */
final readonly class LitBundle
{
    public const string FILE = 'lit-core.min.js';

    private function __construct(
        public string $source,
        public string $contents,
    ) {
    }

    /**
     * @throws RuntimeException
     */
    public static function fetch(Fetcher $fetcher, LitRelease $release): self
    {
        $source = \sprintf('https://raw.githubusercontent.com/lit/dist/%s/core/%s', $release->commit, self::FILE);
        $contents = $fetcher->get($source);
        if ($contents !== $fetcher->get(\sprintf('https://cdn.jsdelivr.net/gh/lit/dist@%s/core/%s', $release->version, self::FILE))) {
            throw new RuntimeException(\sprintf('GitHub and jsDelivr serve a different %s for %s.', self::FILE, $release->version));
        }

        if (!\str_contains($contents, \sprintf('litHtmlVersions??=[]).push("%s")', $release->version))) {
            throw new RuntimeException(\sprintf('The bundle does not hold lit-html %s.', $release->version));
        }

        return new self($source, $contents);
    }

    public function hash(): string
    {
        return \hash('sha256', $this->contents);
    }
}
