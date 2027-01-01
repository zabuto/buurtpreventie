<?php

declare(strict_types=1);

namespace App\Audit\UseCase\VerifyAuditChain;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\AuditEntryRepository;
use App\Audit\Domain\ChainBreak;
use App\Audit\Domain\ChainBreakReason;
use App\Audit\Domain\ChainHasher;
use App\Audit\Domain\ChainReport;
use App\Audit\Domain\ChainVerifier;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\LocalTime;
use App\Shared\Domain\ReadAction;
use App\Shared\Domain\Transaction;

/**
 * Checks both chains of the audit log from the first entry to the head and reports how far each holds, or the first entry
 * that does not, an entry before the first position included. An entry in neither chain is counted, as no walk meets it.
 * Everything is read in one transaction, so heads and entries come from one snapshot: an entry written meanwhile is not
 * taken for a break.
 *
 * @phpstan-import-type VerifiedChain from VerifyAuditChainOutput
 */
#[ReadAction]
final readonly class VerifyAuditChainHandler
{
    private const int BATCH = 500;

    public function __construct(
        private AuditEntryRepository $entries,
        private ChainHasher $hasher,
        private Authorization $authorization,
        private Transaction $transaction,
    ) {
    }

    public function __invoke(VerifyAuditChain $input): VerifyAuditChainOutput
    {
        $this->authorization->denyUnlessGranted('audit.verify');

        return $this->transaction->run(function (): VerifyAuditChainOutput {
            $actions = $this->verify(AuditChain::Actions);
            $logins = $this->verify(AuditChain::Logins);
            $outsideChains = $this->entries->countOutsideChains();

            return new VerifyAuditChainOutput($actions['intact'] && $logins['intact'] && 0 === $outsideChains, $actions, $logins, $outsideChains);
        });
    }

    /**
     * @return VerifiedChain
     */
    private function verify(AuditChain $chain): array
    {
        $report = $this->walk($chain);
        $misplaced = $this->entries->firstBeforeStart($chain);
        $break = null === $misplaced ? $report->break : new ChainBreak(ChainBreakReason::InsertedOrRelinked, $misplaced);
        $intactThroughAt = null === $report->intactThroughAt ? null : LocalTime::of($report->intactThroughAt)->format(\DATE_ATOM);

        return [
            'intact' => null === $break,
            'intactThrough' => $report->intactThrough,
            'intactThroughAt' => $intactThroughAt,
            'checked' => $report->checked,
            'erased' => $report->erased,
            'lastPosition' => $report->head->position,
            'breakReason' => $break?->reason->value,
            'breakPosition' => $break?->position,
        ];
    }

    private function walk(AuditChain $chain): ChainReport
    {
        $head = $this->entries->head($chain);
        $verifier = new ChainVerifier($this->hasher, $chain);
        $position = $chain->start()->position;
        do {
            $batch = $this->entries->chainAfter($chain, $position, self::BATCH);
            foreach ($batch as $entry) {
                $verifier->add($entry);
                $position = (int) $entry->chainPosition();
            }
        } while (self::BATCH === \count($batch) && !$verifier->isBroken());

        return $verifier->finish($head);
    }
}
