<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Php;

use RuntimeException;

/**
 * Stops the app on a PHP release that composer.json refuses. The check of Composer itself, when the app starts, knows
 * the lowest version only, so it lets an old release of a newer line through.
 */
final readonly class PhpRequirement
{
    /**
     * The first accepted release of each line, as in require.php of composer.json; PhpVersionTest compares the two. A
     * later line needs none.
     */
    private const array FIRST_OF_LINE = [
        '8.4' => '8.4.29',
        '8.5' => '8.5.14',
        '8.6' => '8.6.1',
    ];

    /**
     * @throws RuntimeException on a version the app does not run on; the status is set here, as PHP answers an exception
     *     with 200 when display_errors is on
     */
    public static function check(string $version): void
    {
        if (self::isMetBy($version)) {
            return;
        }

        if (!\headers_sent()) {
            \http_response_code(500);
        }

        throw new RuntimeException(\sprintf('The app needs PHP %s or later, and this is PHP %s.', self::firstOfLineOf($version), $version));
    }

    public static function isMetBy(string $version): bool
    {
        return \version_compare($version, self::firstOfLineOf($version), '>=');
    }

    private static function firstOfLineOf(string $version): string
    {
        $line = \implode('.', \array_slice(\explode('.', $version), 0, 2));

        return self::FIRST_OF_LINE[$line] ?? self::FIRST_OF_LINE['8.4'];
    }
}
