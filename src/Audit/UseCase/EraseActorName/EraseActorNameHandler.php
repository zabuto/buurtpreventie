<?php

declare(strict_types=1);

namespace App\Audit\UseCase\EraseActorName;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\AuditEntry;
use App\Audit\Domain\AuditEntryRepository;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Symfony\Component\Uid\Uuid;

/**
 * Shows an erased member in the log as "removed member": the name goes, and so do the changed fields of every entry
 * about the member or a token of theirs, such as the display name the member was added with; the actions stay, and so
 * does the chain.
 *
 * It erases as the last step of the transaction, under the lock on the head: the updates lock the entries and the gaps
 * between them, where a transaction that holds the head may add one.
 */
#[WriteAction(authorization: 'audit.erase_actor_name', audit: AuditEntry::NAME_ERASED)]
final readonly class EraseActorNameHandler
{
    public function __construct(
        private AuditEntryRepository $entries,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
    ) {
    }

    public function __invoke(EraseActorName $input): void
    {
        $memberId = Uuid::fromString($input->memberId);
        $this->authorization->denyUnlessGranted('audit.erase_actor_name', $memberId);

        $this->transaction->run(function () use ($memberId): void {
            $this->transaction->beforeCommit(function () use ($memberId): void {
                $this->entries->lockHead(AuditChain::Actions);
                $this->entries->eraseActorName($memberId);
                $this->entries->eraseChangesAbout($memberId);
            });
            $this->auditTrail->record(new AuditedAction(AuditEntry::NAME_ERASED, 'member', $memberId));
        });
    }
}
