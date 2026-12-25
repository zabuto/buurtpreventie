<?php

declare(strict_types=1);

namespace App\Identity\UseCase\EndMailedLogins;

use App\Identity\Domain\InvitationRepository;
use App\Identity\Domain\LoginChallengeRepository;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Ends the invitations and login codes a member got by mail, such as when the address they went to is not the member's.
 */
#[WriteAction(authorization: 'account.end_mailed_logins', audit: 'account.mailed_logins_ended')]
final readonly class EndMailedLoginsHandler
{
    public function __construct(
        private InvitationRepository $invitations,
        private LoginChallengeRepository $challenges,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(EndMailedLogins $input): void
    {
        $memberId = Uuid::fromString($input->memberId);
        $this->authorization->denyUnlessGranted('account.end_mailed_logins', $memberId);

        $this->transaction->run(function () use ($memberId): void {
            $now = $this->clock->now();
            $invitations = $this->invitations->openOfMember($memberId, $now);
            $challenges = $this->challenges->openOfMember($memberId, $now);
            if ([] === $invitations && [] === $challenges) {
                return;
            }

            foreach ($invitations as $invitation) {
                $invitation->end($now);
            }
            foreach ($challenges as $challenge) {
                $challenge->disarm();
            }

            $this->auditTrail->record(new AuditedAction('account.mailed_logins_ended', 'member', $memberId));
        });
    }
}
