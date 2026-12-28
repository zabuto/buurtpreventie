<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use DateTimeImmutable;
use UnexpectedValueException;

final readonly class NpmTimes
{
    /**
     * @return array<string, DateTimeImmutable> version => publication on npm, prereleases left out
     */
    public static function parse(string $json): array
    {
        $package = \json_decode($json, true);
        $times = \is_array($package) ? $package['time'] ?? null : null;
        if (!\is_array($times)) {
            throw new UnexpectedValueException('npm returned no release times for lit.');
        }

        $publications = [];
        foreach ($times as $version => $time) {
            if (!\is_string($version) || !\is_string($time) || 1 !== \preg_match('/^\d+\.\d+\.\d+$/D', $version)) {
                continue;
            }

            $publications[$version] = new DateTimeImmutable($time);
        }

        return $publications;
    }
}
