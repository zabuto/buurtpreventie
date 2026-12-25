<?php

declare(strict_types=1);

namespace App\Identity\Domain;

/**
 * What one typed code did to a login challenge.
 */
enum CodeAttempt
{
    case Accepted;
    /** The code was wrong, or the challenge takes none; it may take another attempt. */
    case Wrong;
    /** Used, expired or out of attempts: no code works any more. */
    case Ended;
}
