<?php

declare(strict_types=1);

namespace App\Tests\Tools\Lit;

/**
 * What the sources of Lit answer. The tags and release times are real, trimmed to a few versions; the bundle is a
 * short stand-in that carries the version line of the real one.
 */
final readonly class LitSources
{
    public const string TAGS = 'https://api.github.com/repos/lit/dist/tags?per_page=100';
    public const string NPM = 'https://registry.npmjs.org/lit';
    public const string COMMIT_FILE = 'https://raw.githubusercontent.com/lit/dist/bd7a6bc03957d17504dedf30ae1c8bed766d3224/core/lit-core.min.js';
    public const string CDN_FILE = 'https://cdn.jsdelivr.net/gh/lit/dist@3.3.3/core/lit-core.min.js';
    public const string BUNDLE = '(w.litHtmlVersions??=[]).push("3.3.3");';

    /**
     * @return array<string, string> URL => body
     */
    public static function bodies(): array
    {
        return [
            self::TAGS => (string) \file_get_contents(__DIR__ . '/Fixtures/dist-tags.json'),
            self::NPM => (string) \file_get_contents(__DIR__ . '/Fixtures/npm-lit.json'),
            self::COMMIT_FILE => self::BUNDLE,
            self::CDN_FILE => self::BUNDLE,
        ];
    }

    /**
     * @param array<string, string> $releases version => release time, next to 3.3.3
     *
     * @return array<string, string> URL => body
     */
    public static function bodiesWith(array $releases): array
    {
        $tags = [['name' => 'v3.3.3', 'commit' => ['sha' => \str_repeat('a', 40)]]];
        foreach (\array_keys($releases) as $version) {
            $tags[] = ['name' => 'v' . $version, 'commit' => ['sha' => \str_repeat('b', 40)]];
        }

        return [
            self::TAGS => (string) \json_encode($tags),
            self::NPM => (string) \json_encode(['time' => ['3.3.3' => '2026-05-14T03:55:58.007Z', ...$releases]]),
        ];
    }
}
