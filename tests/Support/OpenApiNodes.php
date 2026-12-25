<?php

declare(strict_types=1);

namespace App\Tests\Support;

/**
 * Every object and list of the committed API description by its path, to check a rule on all of them.
 */
final readonly class OpenApiNodes
{
    private const string FILE = __DIR__ . '/../../src/Maintenance/Infrastructure/ApiDescription/openapi.json';

    /**
     * @return array<string, array<array-key, mixed>>
     */
    public static function all(): array
    {
        $document = \json_decode((string) \file_get_contents(self::FILE), associative: true, flags: \JSON_THROW_ON_ERROR);

        return \is_array($document) ? self::walk($document, '') : [];
    }

    /**
     * The types a schema allows, in its type or as the options of its oneOf.
     *
     * @param array<array-key, mixed> $node
     *
     * @return list<string>
     */
    public static function types(array $node): array
    {
        $types = (array) ($node['type'] ?? []);
        foreach (\array_filter((array) ($node['oneOf'] ?? []), \is_array(...)) as $option) {
            $types[] = $option['type'] ?? null;
        }

        return \array_values(\array_filter($types, \is_string(...)));
    }

    /**
     * @param array<array-key, mixed> $node
     *
     * @return array<string, array<array-key, mixed>>
     */
    private static function walk(array $node, string $path): array
    {
        $nodes = [$path => $node];
        foreach (\array_filter($node, \is_array(...)) as $key => $child) {
            $nodes = [...$nodes, ...self::walk($child, $path . '/' . $key)];
        }

        return $nodes;
    }
}
