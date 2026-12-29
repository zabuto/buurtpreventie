<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use Normalizer;

/**
 * The search and uniqueness key of a name: no case, accents or punctuation, and single spaces. Built in PHP rather
 * than left to a database collation, because MariaDB and MySQL disagree on which characters compare equal.
 *
 * Only combining marks go: a letter that does not decompose into base and accent, such as ø, ł, æ or ß, stays.
 * Punctuation counts as a space, so "Jan H." and "jan h" share a key, as do "Jan-Willem" and "Jan Willem".
 */
final readonly class LookupKey
{
    /**
     * The columns of a key are as long as those of a name. A few characters, such as musical notes, make a longer key.
     */
    private const int MAXIMUM_LENGTH = 100;

    private function __construct(
        public string $value,
    ) {
    }

    /**
     * @throws InvalidName for invalid UTF-8, on which Normalizer fails, for a name of only whitespace and punctuation,
     *                     or for one whose key does not fit its column
     * @throws NameHoldsSecret
     */
    public static function fromName(string $name): self
    {
        if (AppSecret::isIn($name)) {
            throw NameHoldsSecret::create();
        }

        $key = self::key($name);
        if ('' === $key) {
            throw new InvalidName('A name needs at least one character besides whitespace and punctuation.');
        }

        if (\mb_strlen($key) > self::MAXIMUM_LENGTH) {
            throw new InvalidName(\sprintf('The key of a name holds at most %d characters.', self::MAXIMUM_LENGTH));
        }

        return new self($key);
    }

    /**
     * The key to search names with, or null for a term with nothing to key, which a search box sends while a name is
     * typed and which searches nothing.
     *
     * @throws InvalidName for invalid UTF-8, on which Normalizer fails
     */
    public static function forSearch(string $term): ?self
    {
        $key = self::key($term);

        return '' === $key ? null : new self($key);
    }

    /**
     * @throws InvalidName for invalid UTF-8
     */
    private static function key(string $name): string
    {
        if (!\mb_check_encoding($name, 'UTF-8')) {
            throw new InvalidName('A name must be valid UTF-8.');
        }

        $decomposed = Normalizer::normalize($name, Normalizer::FORM_D);
        \assert(\is_string($decomposed), 'Normalizer only fails on invalid UTF-8, which is refused above.');

        $bare = (string) \preg_replace(['/\p{Mn}/u', '/[\p{P}\s]+/u'], ['', ' '], $decomposed);

        // Letters that are more than a base with marks, such as Hangul, are longer than the name while decomposed.
        $composed = Normalizer::normalize($bare, Normalizer::FORM_C);
        \assert(\is_string($composed), 'Normalizer only fails on invalid UTF-8, which is refused above.');

        return \mb_strtolower(\trim($composed));
    }
}
