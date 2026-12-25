<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * An e-mail address in the one form it is stored and compared in: trimmed and in lower case. Accents stay, because
 * an address with and one without an accent reach different mailboxes.
 */
final readonly class EmailAddress
{
    /** Parts divided by single dots, as the mailer refuses anything else. */
    private const string LOCAL_PART = "[\\p{L}\\p{M}\\p{N}!#$%&'*+\\/=?^_`{|}~-]+(?:\\.[\\p{L}\\p{M}\\p{N}!#$%&'*+\\/=?^_`{|}~-]+)*";
    private const string DOMAIN = '[\p{L}\p{N}](?:[\p{L}\p{M}\p{N}-]*[\p{L}\p{M}\p{N}])?(?:\.[\p{L}\p{N}](?:[\p{L}\p{M}\p{N}-]*[\p{L}\p{M}\p{N}])?)*';

    private function __construct(
        public string $value,
    ) {
    }

    /**
     * @throws InvalidEmailAddress for invalid UTF-8, which lower-casing would silently corrupt, or for anything
     *                             that is not one local part and one domain around a single @, in a form a mail
     *                             server takes
     */
    public static function fromString(string $address): self
    {
        if (!\mb_check_encoding($address, 'UTF-8')) {
            throw new InvalidEmailAddress('An e-mail address must be valid UTF-8.');
        }

        $normalised = \mb_strtolower(\trim($address));
        if (1 !== \preg_match('/^' . self::LOCAL_PART . '@' . self::DOMAIN . '\z/u', $normalised)) {
            throw new InvalidEmailAddress('An e-mail address needs one local part and one domain around a single @.');
        }

        return new self($normalised);
    }
}
