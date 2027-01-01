<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\NotifyBuddyNeeded;

use App\Patrol\Domain\Round\BuddyCaller;
use App\Patrol\Domain\Round\BuddyMailDays;
use App\Patrol\Domain\Round\RoundRepository;
use App\Settings\UseCase\GetOpenRoundsMailHour\GetOpenRoundsMailHour;
use App\Settings\UseCase\GetOpenRoundsMailHour\GetOpenRoundsMailHourHandler;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\LocalDay;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Psr\Clock\ClockInterface;

/**
 * Mails the walkers who want it which rounds seek a buddy (BuddyCaller), once a day from the hour the association set.
 * The first run from that hour on takes the turn of the day, also with nothing to mail: a buddy who leaves in the
 * evening then causes no mail at night.
 */
#[WriteAction(authorization: 'round.notify_buddy_needed', audit: 'round.buddy_call_sent')]
final readonly class NotifyBuddyNeededHandler
{
    public function __construct(
        private RoundRepository $rounds,
        private BuddyCaller $buddyCaller,
        private BuddyMailDays $mailDays,
        private GetOpenRoundsMailHourHandler $mailHour,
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
            $today = LocalDay::of($now);
            $mailHour = ($this->mailHour)(new GetOpenRoundsMailHour())->hour;
            if ($now < $today->at($mailHour) || !$this->mailDays->claim($today)) {
                return;
            }

            foreach ($this->buddyCaller->call($this->rounds->upcomingForBuddyCallForUpdate($mailHour, $now), $mailHour, $now) as $called) {
                $this->auditTrail->record(new AuditedAction('round.buddy_call_sent', 'round', $called->round->id(), [
                    'recipients' => ['old' => null, 'new' => $called->recipients],
                ]));
            }
        });
    }
}
