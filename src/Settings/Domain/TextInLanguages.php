<?php

declare(strict_types=1);

namespace App\Settings\Domain;

use Locale;

/**
 * A text the association wrote in one or more languages below each other. A line with only a language code, such as
 * `[en]`, gives the language of what follows it, so a screen reader pronounces each part right; anything else between
 * brackets stays text, so the admin sees a typing error.
 */
final readonly class TextInLanguages
{
    private const string CODE_LINE = '/^\h*\[([a-z]{2})\]\h*$/Du';

    /**
     * @param string $language the language of the text above the first code
     *
     * @return list<array{language: string, text: string}> without the codes, and without a part that has no text
     */
    public static function partsOf(string $text, string $language): array
    {
        $parts = [];
        $partLanguage = $language;
        $lines = [];
        foreach (\explode("\n", $text) as $line) {
            $code = self::codeOn($line);
            if (null === $code) {
                $lines[] = $line;

                continue;
            }

            $parts[] = self::part($partLanguage, $lines);
            $partLanguage = $code;
            $lines = [];
        }

        $parts[] = self::part($partLanguage, $lines);

        return \array_values(\array_filter($parts, static fn(array $part): bool => '' !== $part['text']));
    }

    private static function codeOn(string $line): ?string
    {
        $matches = [];

        return 1 === \preg_match(self::CODE_LINE, $line, $matches) && self::isLanguage($matches[1]) ? $matches[1] : null;
    }

    /**
     * Whether the code has a name; for a code it does not know, `Locale` gives the code itself.
     */
    private static function isLanguage(string $code): bool
    {
        return $code !== Locale::getDisplayLanguage($code, 'en');
    }

    /**
     * @param list<string> $lines
     *
     * @return array{language: string, text: string}
     */
    private static function part(string $language, array $lines): array
    {
        return ['language' => $language, 'text' => \trim(\implode("\n", $lines))];
    }
}
