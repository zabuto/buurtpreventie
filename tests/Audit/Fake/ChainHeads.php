<?php

declare(strict_types=1);

namespace App\Tests\Audit\Fake;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\ChainLink;

/**
 * The head of each chain and whether the lock that every writer of the log shares is taken.
 */
final class ChainHeads
{
    private bool $areLocked = false;

    /** @var array<string, ChainLink> */
    private array $moved = [];

    public function of(AuditChain $chain): ChainLink
    {
        return $this->moved[$chain->value] ?? $chain->start();
    }

    public function lock(AuditChain $chain): ChainLink
    {
        $this->areLocked = true;

        return $this->of($chain);
    }

    public function areLocked(): bool
    {
        return $this->areLocked;
    }

    public function move(string $chain, ChainLink $link): void
    {
        $this->moved[$chain] = $link;
    }
}
