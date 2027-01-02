<?php

declare(strict_types=1);

namespace App\Settings\Domain;

/**
 * A place outside the app to share or report something: a group chat, a site of the municipality or a phone number.
 * Each text is plain and on one line.
 */
final readonly class ContactLink
{
    private const array FIELDS = ['name' => true, 'link' => true, 'explanation' => true];

    private const int LONGEST_NAME = 40;
    private const int LONGEST_LINK = 255;
    private const int LONGEST_EXPLANATION = 100;

    private const string PHONE_NUMBER = '/^\+?[0-9 ()\-]+$/D';
    /** The number of a municipality is 14 and its area code, which has at least three digits, such as 14 099. */
    private const int FEWEST_PHONE_DIGITS = 5;
    private const string EMERGENCY_NUMBER = '112';

    private function __construct(
        /** At most 40 characters. */
        public string $name,
        /** An https address or a phone number of at least five digits, but never 112; at most 255 characters. */
        public string $link,
        /** At most 100 characters. */
        public ?string $explanation,
    ) {
    }

    /**
     * @param array<string, mixed> $row the fields as the admin sent them, so each is checked to be known, to be there and to be text
     * @param string $position the place in the list, which a refusal names with the field
     *
     * @throws InvalidContactLink
     * @throws EmergencyNumberAsContactLink
     */
    public static function fromRow(array $row, string $position): self
    {
        $unknown = \array_key_first(\array_diff_key($row, self::FIELDS));
        if (null !== $unknown) {
            throw new InvalidContactLink(\sprintf('%s[%s]', $position, $unknown), 'A contact link has a name, a link and an explanation only.');
        }

        $explanation = self::text($row['explanation'] ?? '', self::LONGEST_EXPLANATION, $position . '[explanation]');

        return new self(
            self::required($row['name'] ?? '', self::LONGEST_NAME, $position . '[name]'),
            self::link($row['link'] ?? '', $position . '[link]'),
            '' === $explanation ? null : $explanation,
        );
    }

    /**
     * @throws InvalidContactLink
     * @throws EmergencyNumberAsContactLink
     */
    private static function link(mixed $value, string $field): string
    {
        $link = self::required($value, self::LONGEST_LINK, $field);
        if (WebAddress::isSafe($link)) {
            return $link;
        }

        $digits = (string) \preg_replace('/[^0-9]/', '', $link);
        $isPhoneNumber = 1 === \preg_match(self::PHONE_NUMBER, $link);
        if ($isPhoneNumber && self::EMERGENCY_NUMBER === $digits) {
            throw new EmergencyNumberAsContactLink($field);
        }

        if (!$isPhoneNumber || \strlen($digits) < self::FEWEST_PHONE_DIGITS) {
            throw new InvalidContactLink($field, 'A contact link is an https address without a user name, or a phone number of at least five digits.');
        }

        return $link;
    }

    /**
     * @throws InvalidContactLink
     */
    private static function required(mixed $value, int $longest, string $field): string
    {
        $text = self::text($value, $longest, $field);

        return '' === $text ? throw new InvalidContactLink($field, 'A contact link needs a name and a link.') : $text;
    }

    /**
     * @throws InvalidContactLink
     */
    private static function text(mixed $value, int $longest, string $field): string
    {
        $text = \is_string($value) ? \trim((string) \preg_replace('/\s+/u', ' ', $value)) : null;
        if (null === $text || \mb_strlen($text) > $longest) {
            throw new InvalidContactLink($field, \sprintf('This field takes text of at most %d characters.', $longest));
        }

        return $text;
    }
}
