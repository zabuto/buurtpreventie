<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

/**
 * The ids of rounds as one parameter of a notification, which holds only strings and integers.
 */
final readonly class RoundIdList
{
    /**
     * @param array<Round> $rounds
     */
    public static function of(array $rounds): string
    {
        return \implode(',', \array_map(static fn(Round $round): string => $round->id()->toRfc4122(), $rounds));
    }

    /**
     * @return list<string>
     */
    public static function parse(string $ids): array
    {
        return \array_values(\array_filter(\explode(',', $ids)));
    }
}
