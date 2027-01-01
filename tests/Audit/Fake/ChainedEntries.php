<?php

declare(strict_types=1);

namespace App\Tests\Audit\Fake;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\AuditEntry;

/**
 * The stored entries as a check of the chains reads them.
 */
final readonly class ChainedEntries
{
    /**
     * @param list<AuditEntry> $entries
     */
    public function __construct(
        private array $entries,
    ) {
    }

    /**
     * @return list<AuditEntry>
     */
    public function after(AuditChain $chain, int $position, int $limit): array
    {
        $entries = \array_filter($this->in($chain), static fn(AuditEntry $entry): bool => $entry->chainPosition() > $position);
        \usort($entries, static fn(AuditEntry $a, AuditEntry $b): int => $a->chainPosition() <=> $b->chainPosition());

        return \array_slice($entries, 0, $limit);
    }

    public function firstBeforeStart(AuditChain $chain): ?int
    {
        $positions = \array_filter(
            \array_map(static fn(AuditEntry $entry): int => (int) $entry->chainPosition(), $this->in($chain)),
            static fn(int $position): bool => $position < 1,
        );

        return [] === $positions ? null : \min($positions);
    }

    public function countOutsideChains(): int
    {
        return \count(\array_filter($this->entries, static fn(AuditEntry $entry): bool => null === AuditChain::tryFrom($entry->chain())));
    }

    /**
     * @return array<int, AuditEntry>
     */
    private function in(AuditChain $chain): array
    {
        return \array_filter($this->entries, static fn(AuditEntry $entry): bool => $entry->chain() === $chain->value);
    }
}
