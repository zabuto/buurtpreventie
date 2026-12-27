<?php

declare(strict_types=1);

namespace App\Settings\Domain;

/**
 * The rule for every address of another site the app links to.
 */
final readonly class WebAddress
{
    /**
     * Whether it is an https address with a host and no user name: a user name in front of the host is a known way to
     * make a link look like it leads somewhere else.
     */
    public static function isSafe(string $address): bool
    {
        $parts = \parse_url($address);

        return (
            false !== \filter_var($address, \FILTER_VALIDATE_URL)
                && \is_array($parts)
                && 'https' === ($parts['scheme'] ?? null)
                && '' !== ($parts['host'] ?? '')
                && !\array_key_exists('user', $parts)
        );
    }
}
