<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * An API token or an invitation, as RandomSecretGenerator makes them, inside a text somebody typed. Whoever reads such
 * a text could use the secret.
 */
final readonly class AppSecret
{
    private const string PATTERN = '/(bp[ti]_)[0-9a-f]{64}/';

    public static function isIn(string $text): bool
    {
        return 1 === \preg_match(self::PATTERN, $text);
    }

    /**
     * The prefix stays, to show what stood there.
     */
    public static function cutToPrefixIn(string $text): string
    {
        return (string) \preg_replace(self::PATTERN, '$1…', $text);
    }
}
