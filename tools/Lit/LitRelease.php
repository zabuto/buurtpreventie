<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use DateTimeImmutable;

final readonly class LitRelease
{
    /**
     * @param string $commit the commit in lit/dist that the tag of this version points to
     * @param DateTimeImmutable|null $seen when the weekly workflow first saw this version at this commit
     * @param bool $moved whether the workflow saw the tag of this version at another commit
     */
    public function __construct(
        public string $version,
        public string $commit,
        public DateTimeImmutable $published,
        public ?DateTimeImmutable $seen,
        public bool $moved,
    ) {
    }

    public static function majorOf(string $version): int
    {
        return (int) $version;
    }

    /**
     * Why this release cannot be used yet, or null when it can. The publication on npm alone is not enough: the tag of an
     * old version can get a new commit.
     */
    public function refusal(int $days, DateTimeImmutable $now): ?string
    {
        return match (true) {
            $this->moved => \sprintf('The tag of Lit %s moved to another commit.', $this->version),
            null === $this->seen => \sprintf('The weekly job has not seen Lit %s at %s yet.', $this->version, $this->commit),
            \max($this->published, $this->seen)->modify(\sprintf('+%d days', $days)) > $now => \sprintf(
                'Lit %s has not waited %d days.',
                $this->version,
                $days,
            ),
            default => null,
        };
    }

    public function isNewerThan(string $version): bool
    {
        return \version_compare($this->version, $version, '>');
    }
}
