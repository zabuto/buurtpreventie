<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Log;

use DateTimeImmutable;
use Stringable;

/**
 * One line per message, with every control character shown as its code: a message can hold text a client sent, and a
 * line break in it would pass for a line of the app.
 */
final readonly class SingleLineFormat
{
    /**
     * The signature Symfony's logger calls its formatter with.
     *
     * @param array<array-key, mixed> $context
     */
    public function __invoke(string $level, string $message, array $context, bool $prefixDate = true): string
    {
        $values = [];
        foreach ($context as $key => $value) {
            $values['{' . $key . '}'] =
                null === $value || \is_scalar($value) || $value instanceof Stringable
                    ? (string) $value
                    : '[' . \get_debug_type($value) . ']';
        }

        $line = \sprintf('[%s] %s', $level, \strtr($message, $values));
        $date = $prefixDate ? new DateTimeImmutable()->format(\DATE_RFC3339) . ' ' : '';

        return $date . \addcslashes($line, "\0..\37\177");
    }
}
