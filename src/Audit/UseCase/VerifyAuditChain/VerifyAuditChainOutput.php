<?php

declare(strict_types=1);

namespace App\Audit\UseCase\VerifyAuditChain;

/**
 * Of each chain: `intactThrough` is the position of the last entry that holds, 0 when none does, and `intactThroughAt`
 * its time on the local clock; `checked` counts the entries that hold, and `erased` those of them whose changed fields
 * were erased with the member. `lastPosition` is the one the head names, worth noting down: the chain cannot show that
 * someone removed the newest entries and set the head back to an earlier one. `breakReason` is changed_content,
 * missing_entry, inserted_or_relinked or head_mismatch, and `breakPosition` that of the entry that does not hold, of the
 * missing entry, or of the head.
 *
 * @phpstan-type VerifiedChain array{
 *     intact: bool,
 *     intactThrough: int,
 *     intactThroughAt: string|null,
 *     checked: int,
 *     erased: int,
 *     lastPosition: int,
 *     breakReason: string|null,
 *     breakPosition: int|null,
 * }
 */
final readonly class VerifyAuditChainOutput
{
    /**
     * @param bool $intact whether both chains hold and no entry stands outside them
     * @param VerifiedChain $actions
     * @param VerifiedChain $logins
     * @param int $outsideChains entries in a chain the app does not know, which it never writes
     */
    public function __construct(
        public bool $intact,
        public array $actions,
        public array $logins,
        public int $outsideChains,
    ) {
    }
}
