<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Log;

use Throwable;

/**
 * What went wrong, for a value that a log message names: the error log shows no exception from the context. The text of
 * the exception stays out, as the answer of a mail server can hold the address of a member.
 */
final readonly class Cause
{
    public static function of(Throwable $throwable): string
    {
        return \sprintf(
            '%s (code %s) at %s line %d',
            $throwable::class,
            (string) $throwable->getCode(),
            \basename($throwable->getFile()),
            $throwable->getLine(),
        );
    }
}
