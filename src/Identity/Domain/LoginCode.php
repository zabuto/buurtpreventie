<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use SensitiveParameter;

/**
 * A one-time login code of eight digits: with the 30 guesses an hour that the limits leave at one address, a year of
 * guessing has a chance of about 1 in 400. Digits only, so 0 and O or 1 and l never get mixed up and a phone offers its
 * number pad.
 */
final readonly class LoginCode
{
    /**
     * The code as typed or pasted, without the spaces and hyphens a member adds or copies along.
     */
    public static function typed(#[SensitiveParameter] string $input): string
    {
        return (string) \preg_replace('/[\s\x{00A0}-]+/u', '', $input);
    }

    /**
     * The code in two groups of four, as the mail shows it.
     */
    public static function shown(#[SensitiveParameter] string $code): string
    {
        return \substr($code, 0, 4) . ' ' . \substr($code, 4);
    }
}
