<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use InvalidArgumentException;

/**
 * Not valid UTF-8, nothing but whitespace and punctuation, or characters that make too long a key: no key can tell such
 * a name apart.
 */
final class InvalidName extends InvalidArgumentException implements InvalidValue
{
}
