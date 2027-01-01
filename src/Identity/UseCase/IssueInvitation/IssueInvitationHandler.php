<?php

declare(strict_types=1);

namespace App\Identity\UseCase\IssueInvitation;

use App\Identity\Domain\AccountRepository;
use App\Identity\Domain\CredentialPolicy;
use App\Identity\Domain\Invitation;
use App\Identity\Domain\InvitationRepository;
use App\Identity\Domain\InviteeInactive;
use App\Identity\Domain\SecretGenerator;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\NotFound;
use App\Shared\Domain\Notification;
use App\Shared\Domain\Notifier;
use App\Shared\Domain\RecentAuthentication;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Mails a member a link that logs them in once, and ends the member's earlier invitations. The secret comes back
 * only to an admin with a recent login inviting a member who never logged in: for any other member the link would log
 * the admin in as someone who has a way in of their own. An invitation whose link an admin saw opens nothing once they
 * are no active admin.
 */
#[WriteAction(authorization: 'account.issue_invitation', audit: 'account.invitation_issued')]
final readonly class IssueInvitationHandler
{
    public function __construct(
        private MemberDirectory $members,
        private InvitationRepository $invitations,
        private AccountRepository $accounts,
        private SecretGenerator $secretGenerator,
        private Notifier $notifier,
        private Authorization $authorization,
        private ExecutionContext $executionContext,
        private CredentialPolicy $policy,
        private RecentAuthentication $recentAuthentication,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws NotFound for an unknown member
     * @throws InviteeInactive for a deactivated or erased member
     */
    public function __invoke(IssueInvitation $input): IssueInvitationOutput
    {
        $memberId = Uuid::fromString($input->memberId);
        $this->authorization->denyUnlessGranted('account.issue_invitation', $memberId);

        if (null === $this->members->identity($memberId)) {
            throw NotFound::forId('member', $memberId);
        }

        $secret = $this->secretGenerator->newInvitationSecret();
        $now = $this->clock->now();
        $shownTo = $this->transaction->run(function () use ($memberId, $secret, $now): ?Uuid {
            // The lock also reads the member afresh, so the mail goes to the address a change at the same time leaves.
            if (!$this->members->isActiveUntilCommit($memberId)) {
                throw InviteeInactive::forMember($memberId);
            }

            foreach ($this->invitations->openOfMember($memberId, $now) as $earlier) {
                $earlier->end($now);
            }

            $shownTo = $this->adminToHandItOn($memberId);
            $this->invitations->add(Invitation::issue($memberId, $secret, $now, $shownTo));
            $this->auditTrail->record(new AuditedAction('account.invitation_issued', 'member', $memberId));
            $this->notifier->send(new Notification($memberId, 'account.invitation', [
                'secret' => $secret,
                'hours' => Invitation::VALIDITY_IN_HOURS,
            ]));

            return $shownTo;
        });

        return new IssueInvitationOutput(null === $shownTo ? null : $secret);
    }

    private function adminToHandItOn(Uuid $memberId): ?Uuid
    {
        $actor = $this->executionContext->actor();
        $mayHandOn =
            null !== $actor
            && $this->policy->maySeeInvitationLink($actor)
            && $this->recentAuthentication->isRecent()
            && null === $this->accounts->ofMember($memberId)?->lastLoginAt();

        return $mayHandOn ? $actor->memberId : null;
    }
}
