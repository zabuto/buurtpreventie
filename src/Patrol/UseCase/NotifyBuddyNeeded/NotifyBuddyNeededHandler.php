<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\NotifyBuddyNeeded;

use App\Patrol\Domain\Round\BuddyCaller;
use App\Patrol\Domain\Round\RoundRepository;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Psr\Clock\ClockInterface;

/**
 * Mails the walkers who want it which rounds seek a buddy, once a call is due (BuddyCaller). Each round remembers its
 * call and each member their last mail, so a run every few minutes repeats nothing.
 */
#[WriteAction(authorization: 'round.notify_buddy_needed', audit: 'round.buddy_call_sent')]
final readonly class NotifyBuddyNeededHandler
{
    public function __construct(
        private RoundRepository $rounds,
        private BuddyCaller $buddyCaller,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(NotifyBuddyNeeded $input): void
    {
        $this->authorization->denyUnlessGranted('round.notify_buddy_needed');

        $this->transaction->run(function (): void {
            $now = $this->clock->now();
            foreach ($this->buddyCaller->call($this->rounds->upcomingForBuddyCall($now), $now) as $called) {
                $this->auditTrail->record(new AuditedAction('round.buddy_call_sent', 'round', $called->round->id(), [
                    'recipients' => ['old' => null, 'new' => $called->recipients],
                ]));
            }
        });
    }
}
