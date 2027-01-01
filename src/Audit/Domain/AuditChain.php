<?php

declare(strict_types=1);

namespace App\Audit\Domain;

use App\Shared\Domain\AuditKind;

/**
 * The chains of the audit log. Pruning takes the oldest entries of a chain as one block, so entries that are kept for a
 * different time stand in different chains.
 */
enum AuditChain: string
{
    case Actions = 'actions';
    case Logins = 'logins';

    public static function of(AuditKind $kind): self
    {
        return match ($kind) {
            AuditKind::Action => self::Actions,
            AuditKind::Login => self::Logins,
        };
    }

    /**
     * Where the chain starts when it is empty: the first entry takes position 1. Each chain has a start of its own, so
     * an entry fits in one chain only, as every hash builds on the one before.
     */
    public function start(): ChainLink
    {
        return new ChainLink(0, match ($this) {
            self::Actions => \str_repeat("\0", ChainLink::HASH_LENGTH),
            self::Logins => \hash('sha256', 'audit-chain:logins', binary: true),
        });
    }
}
