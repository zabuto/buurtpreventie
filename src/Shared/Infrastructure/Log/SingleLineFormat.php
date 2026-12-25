<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Log;

use DateTimeImmutable;
use DateTimeInterface;
use Stringable;

/**
 * One line per message, with every control character and line separator shown as its code: a message can hold text a
 * client sent, and a line break in it would pass for a line of the app.
 */
final readonly class SingleLineFormat
{
    /**
     * The control characters above ASCII and the line and paragraph separator, as bytes: a pattern for UTF-8 refuses
     * a message with one invalid byte.
     */
    private const string BREAKS_ABOVE_ASCII = '/\xC2[\x80-\x9F]|\xE2\x80[\xA8\xA9]/';

    /**
     * The signature Symfony's logger calls its formatter with.
     *
     * @param array<array-key, mixed> $context
     */
    public function __invoke(string $level, string $message, array $context, bool $prefixDate = true): string
    {
        $values = [];
        foreach ($context as $key => $value) {
            $values['{' . $key . '}'] = self::shown($value);
        }

        $date = $prefixDate ? new DateTimeImmutable()->format(\DATE_RFC3339) . ' ' : '';

        return $date . self::onOneLine(\sprintf('[%s] %s', $level, \strtr($message, $values)));
    }

    private static function shown(mixed $value): string
    {
        return match (true) {
            null === $value, \is_scalar($value), $value instanceof Stringable => (string) $value,
            $value instanceof DateTimeInterface => $value->format(\DATE_RFC3339),
            default => '[' . \get_debug_type($value) . ']',
        };
    }

    private static function onOneLine(string $text): string
    {
        $line = \addcslashes($text, "\0..\37\177");

        return (string) \preg_replace_callback(
            self::BREAKS_ABOVE_ASCII,
            static fn(array $match): string => \addcslashes($match[0], "\x80..\xFF"),
            $line,
        );
    }
}
