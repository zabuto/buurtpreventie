<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * A phone number as a walker types it, with whitespace tidied. Only its characters and digit count are checked:
 * walkers call each other from it, the app never dials it.
 */
final readonly class PhoneNumber
{
    private function __construct(
        public string $value,
    ) {
    }

    /**
     * @throws InvalidPhoneNumber for anything but digits, spaces, brackets and hyphens, with an optional
     *                                  leading plus, and at least six digits
     */
    public static function fromString(string $number): self
    {
        $number = \trim((string) \preg_replace('/\s+/u', ' ', $number));

        if (1 !== \preg_match('/^\+?[0-9 ()\-]+$/', $number)) {
            throw new InvalidPhoneNumber('A phone number holds digits, spaces, brackets and hyphens only, after an optional plus.');
        }

        if (\preg_match_all('/[0-9]/', $number) < 6) {
            throw new InvalidPhoneNumber('A phone number holds at least six digits.');
        }

        return new self($number);
    }
}
