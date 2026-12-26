<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use DateTimeImmutable;

final readonly class LitRelease
{
    /**
     * @param string $commit the commit in lit/dist that the tag of this version points to
     */
    public function __construct(
        public string $version,
        public string $commit,
        public DateTimeImmutable $published,
    ) {
    }

    public static function majorOf(string $version): int
    {
        return (int) $version;
    }

    public function hasWaited(int $days, DateTimeImmutable $now): bool
    {
        return $this->published->modify(\sprintf('+%d days', $days)) <= $now;
    }

    public function isNewerThan(string $version): bool
    {
        return \version_compare($this->version, $version, '>');
    }
}
