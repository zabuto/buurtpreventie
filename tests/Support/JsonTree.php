<?php

declare(strict_types=1);

namespace App\Tests\Support;

use stdClass;

/**
 * Finds a node in decoded JSON by the keys that lead to it. Objects stay objects, so {} and [] remain apart.
 */
final readonly class JsonTree
{
    public static function find(mixed $node, string ...$keys): mixed
    {
        foreach ($keys as $key) {
            if (!$node instanceof stdClass) {
                return null;
            }

            $node = \get_object_vars($node)[$key] ?? null;
        }

        return $node;
    }

    /**
     * @return array<array-key, mixed> the members of the object the keys lead to; none when there is no object
     */
    public static function members(mixed $node, string ...$keys): array
    {
        $found = self::find($node, ...$keys);

        return $found instanceof stdClass ? \get_object_vars($found) : [];
    }

    /**
     * The keys as a JSON pointer in the fragment of a URI (RFC 6901).
     */
    public static function pointer(string ...$keys): string
    {
        return \implode('', \array_map(
            static fn(string $key): string => '/' . \rawurlencode(\strtr($key, ['~' => '~0', '/' => '~1'])),
            $keys,
        ));
    }
}
