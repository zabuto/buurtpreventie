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
    public const string ISSUES = 'https://api.github.com/repos/zabuto/buurtpreventie/issues?creator=app%2Fgithub-actions&state=all&per_page=100';
    public const string COMMIT = 'bd7a6bc03957d17504dedf30ae1c8bed766d3224';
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
            self::ISSUES => self::issues([['3.3.3', self::COMMIT, '2026-05-14T03:00:00Z']]),
            self::COMMIT_FILE => self::BUNDLE,
            self::CDN_FILE => self::BUNDLE,
        ];
    }

    /**
     * @param array<string, string> $releases version => release time, next to 3.3.3, at which the workflow saw each too
     *
     * @return array<string, string> URL => body
     */
    public static function bodiesWith(array $releases): array
    {
        $tags = [['name' => 'v3.3.3', 'commit' => ['sha' => \str_repeat('a', 40)]]];
        $seen = [];
        foreach ($releases as $version => $time) {
            $tags[] = ['name' => 'v' . $version, 'commit' => ['sha' => \str_repeat('b', 40)]];
            $seen[] = [$version, \str_repeat('b', 40), $time];
        }

        return [
            self::TAGS => (string) \json_encode($tags),
            self::NPM => (string) \json_encode(['time' => ['3.3.3' => '2026-05-14T03:55:58.007Z', ...$releases]]),
            self::ISSUES => self::issues($seen),
        ];
    }

    /**
     * @param list<array{string, string, string}> $sightings version, commit and time
     */
    public static function issues(array $sightings, string $author = 'github-actions[bot]'): string
    {
        $issues = [['title' => 'Lit: newer release or failed check', 'user' => ['login' => 'github-actions[bot]'], 'created_at' => '2026-01-01T00:00:00Z']];
        foreach ($sightings as [$version, $commit, $time]) {
            $issues[] = ['title' => \sprintf('Lit %s at %s', $version, $commit), 'user' => ['login' => $author], 'created_at' => $time];
        }

        return (string) \json_encode($issues);
    }
}
