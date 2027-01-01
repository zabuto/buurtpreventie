<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * An email address in the one form it is stored and compared in: trimmed and in lower case. Accents stay, because
 * an address with and one without an accent reach different mailboxes.
 */
final readonly class EmailAddress
{
    /** Parts divided by single dots, as the mailer refuses anything else. */
    private const string LOCAL_PART = "[\\p{L}\\p{M}\\p{N}!#$%&'*+\\/=?^_`{|}~-]+(?:\\.[\\p{L}\\p{M}\\p{N}!#$%&'*+\\/=?^_`{|}~-]+)*";
    private const string DOMAIN = '[\p{L}\p{N}](?:[\p{L}\p{M}\p{N}-]*[\p{L}\p{M}\p{N}])?(?:\.[\p{L}\p{N}](?:[\p{L}\p{M}\p{N}-]*[\p{L}\p{M}\p{N}])?)*';

    /** What its column holds. Lower case can be longer than what was typed, as it gives some letters a mark of their own. */
    private const int LONGEST = 180;

    private function __construct(
        public string $value,
    ) {
    }

    /**
     * @throws InvalidEmailAddress for invalid UTF-8, which lower-casing would silently corrupt, or for anything
     *                             that is not one local part and one domain around a single @, in a form a mail
     *                             server takes, or is too long to store
     */
    public static function fromString(string $address): self
    {
        if (!\mb_check_encoding($address, 'UTF-8')) {
            throw new InvalidEmailAddress('An email address must be valid UTF-8.');
        }

        $normalised = \mb_strtolower(\trim($address));
        if (1 !== \preg_match('/^' . self::LOCAL_PART . '@' . self::DOMAIN . '\z/u', $normalised)) {
            throw new InvalidEmailAddress('An email address needs one local part and one domain around a single @.');
        }
        if (\mb_strlen($normalised) > self::LONGEST) {
            throw new InvalidEmailAddress(\sprintf('An email address has at most %d characters in lower case.', self::LONGEST));
        }

        return new self($normalised);
    }
}
