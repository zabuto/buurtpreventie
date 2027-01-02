<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use DateTimeImmutable;

/**
 * When the weekly workflow first saw each release in lit/dist. It opens an issue per version and commit, and GitHub sets
 * the date of an issue, so whoever pushes to lit/dist cannot make a commit look older than it is.
 */
final readonly class Sightings
{
    public const string ISSUES =
        'https://api.github.com/repos/zabuto/buurtpreventie/issues?creator=app%2Fgithub-actions&state=all&per_page=' . WorkflowIssues::PER_PAGE;

    /**
     * @param array<string, array<string, DateTimeImmutable>> $moments version => commit => first seen
     */
    private function __construct(
        private array $moments,
    ) {
    }

    public static function parse(string ...$pages): self
    {
        $moments = [];
        foreach (\array_merge(...\array_map(WorkflowIssues::parse(...), \array_values($pages))) as ['title' => $title, 'opened' => $opened]) {
            if (1 !== \preg_match('/^Lit (\d+\.\d+\.\d+) at ([0-9a-f]{40})$/D', $title, $match)) {
                continue;
            }

            [, $version, $commit] = $match;
            $moments[$version][$commit] = \min($moments[$version][$commit] ?? $opened, $opened);
        }

        return new self($moments);
    }

    /**
     * The title of the issue that records a release. `parse()` reads it back.
     */
    public static function titleFor(LitRelease $release): string
    {
        return \sprintf('Lit %s at %s', $release->version, $release->commit);
    }

    public function firstSeen(string $version, string $commit): ?DateTimeImmutable
    {
        return $this->moments[$version][$commit] ?? null;
    }

    public function knowsAnotherCommit(string $version, string $commit): bool
    {
        return [] !== \array_diff_key($this->moments[$version] ?? [], [$commit => true]);
    }
}
