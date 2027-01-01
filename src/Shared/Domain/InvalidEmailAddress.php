<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use InvalidArgumentException;

/**
 * Not one local part and one domain around a single @, not valid UTF-8, or too long to store.
 */
final class InvalidEmailAddress extends InvalidArgumentException implements InvalidValue
{
}
