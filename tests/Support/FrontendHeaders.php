<?php

declare(strict_types=1);

namespace App\Tests\Support;

/**
 * The headers that frontend/.htaccess puts on every file of the frontend. The browser tests send the same ones, so a
 * script or style that the policy refuses fails there and not at an association.
 */
final readonly class FrontendHeaders
{
    private const string FILE = __DIR__ . '/../../frontend/.htaccess';

    /**
     * @return array<string, string> name => value
     */
    public static function all(): array
    {
        \preg_match_all('/^\s*Header always set (\S+) "([^"]*)"$/m', (string) \file_get_contents(self::FILE), $matches);

        return \array_combine($matches[1], $matches[2]);
    }
}
