<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use UnexpectedValueException;

final readonly class DistTags
{
    /**
     * @return array<string, string> version => commit of its tag, prereleases left out
     */
    public static function parse(string $json): array
    {
        $tags = \json_decode($json, true);
        if (!\is_array($tags) || !\array_is_list($tags)) {
            throw new UnexpectedValueException('GitHub returned no tag list for lit/dist.');
        }

        $commits = [];
        foreach ($tags as $tag) {
            if (!\is_array($tag) || !\is_array($tag['commit'] ?? null)) {
                continue;
            }

            $commits = [...$commits, ...self::commitOf($tag['name'] ?? null, $tag['commit']['sha'] ?? null)];
        }

        return $commits;
    }

    /**
     * @return array<string, string>
     */
    private static function commitOf(mixed $name, mixed $commit): array
    {
        if (!\is_string($name) || !\is_string($commit) || 1 !== \preg_match('/^v(\d+\.\d+\.\d+)$/D', $name, $match)) {
            return [];
        }

        return [$match[1] => $commit];
    }
}
