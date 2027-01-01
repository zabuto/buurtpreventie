<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\AuditEntry;
use App\Audit\Domain\AuditEntryRepository;
use App\Audit\Domain\ChainHasher;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\MemberNames;
use App\Shared\Domain\Transaction;
use Override;
use Psr\Clock\ClockInterface;

/**
 * Links each entry to its chain as the last step of the running transaction: it locks the head, takes the next
 * position and stores the entry with the change it describes.
 *
 * Last, because a lock on the head taken any earlier would be held while the transaction waits for another lock,
 * such as that of a round, and two such transactions could deadlock. A rollback drops the step, so a failed
 * transaction takes no position.
 *
 * The lock also tells which members the log has erased: an entry of or about one of them joins without what names them.
 */
final readonly class ChainedAuditTrail implements AuditTrail
{
    public function __construct(
        private AuditEntryRepository $entries,
        private Transaction $transaction,
        private ChainHasher $hasher,
        private ClockInterface $clock,
        private ExecutionContext $executionContext,
        private MemberNames $memberNames,
    ) {
    }

    #[Override]
    public function record(AuditedAction $action): void
    {
        $actorId = $this->executionContext->actor()?->memberId;
        $entry = AuditEntry::of(
            $action,
            $actorId,
            null === $actorId ? null : $this->memberNames->displayNameOf($actorId),
            $this->executionContext->channel(),
            $this->clock->now(),
        );

        $chain = AuditChain::of($action->kind);
        $this->transaction->beforeCommit(function () use ($entry, $chain): void {
            $entry->link($this->entries->lockHead($chain), $this->hasher);
            $this->forgetErasedMembers($entry);
            $this->entries->append($entry);
        });
    }

    /**
     * Removes what erasing a member removes from the entries stored by then.
     */
    private function forgetErasedMembers(AuditEntry $entry): void
    {
        $actorId = $entry->actorId();
        if (null !== $actorId && $this->entries->isErased($actorId)) {
            $entry->eraseActorName();
            if (AuditEntry::TOKEN_SUBJECT === $entry->subjectType()) {
                $entry->eraseChanges();
            }
        }

        if (AuditEntry::MEMBER_SUBJECT === $entry->subjectType() && $this->entries->isErased($entry->subjectId())) {
            $entry->eraseChanges();
        }
    }
}
