<?php

declare(strict_types=1);

namespace App\Membership\UseCase\DeactivateMember;

use App\Identity\UseCase\EndMailedLogins\EndMailedLogins;
use App\Identity\UseCase\EndMailedLogins\EndMailedLoginsHandler;
use App\Identity\UseCase\EndRememberedLogins\EndRememberedLogins;
use App\Identity\UseCase\EndRememberedLogins\EndRememberedLoginsHandler;
use App\Identity\UseCase\RevokeMemberApiTokens\RevokeMemberApiTokens;
use App\Identity\UseCase\RevokeMemberApiTokens\RevokeMemberApiTokensHandler;
use App\Membership\Domain\LastAdminGuard;
use App\Patrol\UseCase\WithdrawMemberFromUpcomingRounds\WithdrawMemberFromUpcomingRounds;
use App\Patrol\UseCase\WithdrawMemberFromUpcomingRounds\WithdrawMemberFromUpcomingRoundsHandler;
use App\Shared\Domain\ActingMember;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Symfony\Component\Uid\Uuid;

/**
 * A deactivated member can neither walk nor log in, so they leave every round that has not started and lose every
 * token and login in the same transaction. The password stays; a reactivation brings back nothing else to log in with.
 */
#[WriteAction(authorization: 'member.deactivate', audit: 'member.deactivated')]
final readonly class DeactivateMemberHandler
{
    public function __construct(
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private LastAdminGuard $lastAdminGuard,
        private WithdrawMemberFromUpcomingRoundsHandler $withdrawFromUpcomingRounds,
        private RevokeMemberApiTokensHandler $revokeApiTokens,
        private EndMailedLoginsHandler $endMailedLogins,
        private EndRememberedLoginsHandler $endRememberedLogins,
        private ActingMember $actingMember,
    ) {
    }

    public function __invoke(DeactivateMember $input): void
    {
        $this->transaction->run(function () use ($input): void {
            $member = $this->lastAdminGuard->memberForUpdate(Uuid::fromString($input->memberId));
            $this->actingMember->ensureKeepsRolesUntilCommit('member.deactivate', $member->id());
            $this->authorization->denyUnlessGranted('member.deactivate', $member);
            $this->lastAdminGuard->refuseToLose($member);

            $wasActive = $member->isActive();
            $member->deactivate();
            if (!$wasActive) {
                return;
            }

            $this->auditTrail->record(new AuditedAction('member.deactivated', 'member', $member->id()));

            ($this->withdrawFromUpcomingRounds)(new WithdrawMemberFromUpcomingRounds($input->memberId));
            ($this->revokeApiTokens)(new RevokeMemberApiTokens($input->memberId));
            ($this->endMailedLogins)(new EndMailedLogins($input->memberId));
            ($this->endRememberedLogins)(new EndRememberedLogins($input->memberId));
        });
    }
}
