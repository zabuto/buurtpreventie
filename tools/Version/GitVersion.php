<?php

declare(strict_types=1);

namespace App\Tools\Version;

/**
 * The version Git gives a checkout: the release tag on its commit, or else the newest release with the hash of the commit
 * as build metadata. The newest of the whole repository, as `git describe` finds only tags among the ancestors, and a
 * release tag sits on a merge commit in main that develop never gets.
 */
final readonly class GitVersion
{
    private const string RELEASE_TAG = '/^v\d+\.\d+\.\d+$/D';
    private const string BEFORE_THE_FIRST_RELEASE = 'v0.0.0';

    public function __construct(
        private string $checkout,
    ) {
    }

    /**
     * Null outside a Git checkout, without a commit or without Git.
     */
    public function current(): ?string
    {
        $hash = $this->git('rev-parse', '--short=7', 'HEAD')[0] ?? null;
        if (null === $hash) {
            return null;
        }

        return $this->newestRelease('--points-at', 'HEAD') ?? \sprintf('%s+%s', $this->newestRelease() ?? self::BEFORE_THE_FIRST_RELEASE, $hash);
    }

    private function newestRelease(string ...$filter): ?string
    {
        return \array_find(
            $this->git('tag', '--list', '--sort=-v:refname', ...$filter),
            static fn(string $tag): bool => 1 === \preg_match(self::RELEASE_TAG, $tag),
        );
    }

    /**
     * Naming the Git folder keeps Git from taking a repository around the checkout for its own.
     *
     * @return list<string> the lines of the answer, none when Git refuses
     */
    private function git(string ...$arguments): array
    {
        $pipes = [];
        $process = \proc_open(
            ['git', '--git-dir=' . $this->checkout . '/.git', ...\array_values($arguments)],
            [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
        );
        if (false === $process) {
            return [];
        }

        $answer = \trim((string) \stream_get_contents($pipes[1]));
        \fclose($pipes[1]);

        return 0 === \proc_close($process) && '' !== $answer ? \explode("\n", $answer) : [];
    }
}
