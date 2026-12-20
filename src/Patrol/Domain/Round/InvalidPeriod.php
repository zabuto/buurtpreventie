<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\InvalidValue;
use InvalidArgumentException;

/**
 * A period of rounds ends after its start and stays within a maximum length, a quarter for a list and a year for
 * statistics, so one request never reads the whole history.
 */
final class InvalidPeriod extends InvalidArgumentException implements InvalidValue
{
}
