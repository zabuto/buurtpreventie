<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use DateTimeImmutable;

/**
 * A release of Lit has its publication time on npm and its bundle in the repository lit/dist, under a tag. Neither
 * source is enough: whoever pushes a tag sets the date of its commit, and npm has releases that never got a bundle. When
 * the bundle appeared comes from `Sightings`.
 */
final readonly class LitReleases
{
    private const string TAGS = 'https://api.github.com/repos/lit/dist/tags?per_page=100';
    private const string NPM = 'https://registry.npmjs.org/lit';

    public function __construct(
        private Fetcher $fetcher,
        private DateTimeImmutable $now,
    ) {
    }

    /**
     * @return array<string, LitRelease> version => release, only those with both a publication and a bundle
     */
    public function all(): array
    {
        $publications = NpmTimes::parse($this->fetcher->get(self::NPM));
        $sightings = Sightings::parse(...$this->pagesOfIssues());

        $releases = [];
        foreach (DistTags::parse($this->fetcher->get(self::TAGS)) as $version => $commit) {
            $published = $publications[$version] ?? null;
            if (null !== $published) {
                $seen = $sightings->firstSeen($version, $commit);
                $releases[$version] = new LitRelease($version, $commit, $published, $seen, $sightings->knowsAnotherCommit($version, $commit));
            }
        }

        return $releases;
    }

    /**
     * Every page, as the oldest issues tell whether a tag moved.
     *
     * @return non-empty-list<string>
     */
    private function pagesOfIssues(): array
    {
        $pages = [$this->fetcher->get(Sightings::ISSUES)];
        while (WorkflowIssues::fillAPage($pages[\count($pages) - 1])) {
            $pages[] = $this->fetcher->get(Sightings::ISSUES . '&page=' . (\count($pages) + 1));
        }

        return $pages;
    }

    /**
     * @return list<LitRelease>
     */
    public function unseenSince(string $version): array
    {
        return \array_values(\array_filter($this->all(), static fn(LitRelease $release): bool => null === $release->seen && $release->isNewerThan($version)));
    }

    /**
     * @param callable(LitRelease): bool $eligible
     */
    public function newest(callable $eligible, int $cooldownDays): ?LitRelease
    {
        $releases = \array_filter(
            $this->all(),
            fn(LitRelease $release): bool => $eligible($release) && null === $release->refusal($cooldownDays, $this->now),
        );
        \usort($releases, static fn(LitRelease $a, LitRelease $b): int => \version_compare($b->version, $a->version));

        return $releases[0] ?? null;
    }
}
