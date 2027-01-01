<?php

declare(strict_types=1);

namespace App\Tests\Audit\Domain;

use App\Audit\Domain\AuditChain;
use App\Shared\Domain\AuditKind;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AuditChainTest extends TestCase
{
    /**
     * A stored chain is checked from its start, so another start makes every entry in it fail.
     */
    #[Test]
    public function it_starts_each_chain_at_position_zero_with_a_hash_of_its_own(): void
    {
        $actions = AuditChain::Actions->start();
        $logins = AuditChain::Logins->start();

        $this->assertSame(
            [0, \str_repeat("\0", 32), 0, 'e65ff5aa47f3a92fb7adf56a20be877c02fc826d6ec8d31556afb1c25ac72cb9'],
            [$actions->position, $actions->hash, $logins->position, \bin2hex($logins->hash)],
        );
    }

    #[Test]
    public function it_keeps_entries_about_logging_in_apart_from_all_others(): void
    {
        $chains = [AuditChain::of(AuditKind::Action)->value, AuditChain::of(AuditKind::Login)->value];

        $this->assertSame(['actions', 'logins'], $chains);
    }
}
