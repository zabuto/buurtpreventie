<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use InvalidArgumentException;

/**
 * Somebody pasted an API token or an invitation where a name belongs, and others read names. The message leaves the
 * name out, as it goes to the log.
 */
final class NameHoldsSecret extends InvalidArgumentException implements InvalidValue
{
    public static function create(): self
    {
        return new self('A name holds an API token or an invitation.');
    }
}
