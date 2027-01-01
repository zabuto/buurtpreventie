<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * What an audited action is about, which decides how long the log keeps it: an action 24 months, a login 90 days.
 */
enum AuditKind
{
    case Action;
    /** Getting into an account: a login, a failed one, and the request for a code. */
    case Login;
}
