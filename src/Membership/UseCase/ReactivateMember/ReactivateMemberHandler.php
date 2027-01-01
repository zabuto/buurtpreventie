<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ReactivateMember;

use App\Membership\Domain\MemberRepository;
use App\Shared\Domain\ActingMember;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\ReauthenticationRequired;
use App\Shared\Domain\RecentAuthentication;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Symfony\Component\Uid\Uuid;

/**
 * The roles of the member come back with them, so it needs a recent login as giving a role does.
 */
#[WriteAction(authorization: 'member.reactivate', audit: 'member.reactivated')]
final readonly class ReactivateMemberHandler
{
    public function __construct(
        private MemberRepository $members,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private RecentAuthentication $recentAuthentication,
        private ActingMember $actingMember,
    ) {
    }

    /**
     * @throws ReauthenticationRequired for a member with a role, without a recent login
     */
    public function __invoke(ReactivateMember $input): void
    {
        $this->transaction->run(function () use ($input): void {
            $this->actingMember->ensureKeepsRolesUntilCommit('member.reactivate', Uuid::fromString($input->memberId));
            $member = $this->members->getForUpdate(Uuid::fromString($input->memberId));
            $this->authorization->denyUnlessGranted('member.reactivate', $member);
            if ([] !== $member->roles() && !$this->recentAuthentication->isRecent()) {
                throw ReauthenticationRequired::forAction('member.reactivate');
            }

            $wasActive = $member->isActive();
            $member->reactivate();
            if ($wasActive) {
                return;
            }

            $this->auditTrail->record(new AuditedAction('member.reactivated', 'member', $member->id()));
        });
    }
}
