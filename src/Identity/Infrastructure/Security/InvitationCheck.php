<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\CredentialPolicy;
use App\Identity\Domain\Invitation;
use App\Identity\Domain\InvitationRepository;
use App\Shared\Domain\Actor;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\Transaction;
use App\Shared\Infrastructure\Security\MemberUser;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

/**
 * Accepts an invitation, run by the passport of InvitationAuthenticator after the login throttling, for an active
 * member only.
 */
final readonly class InvitationCheck
{
    public function __construct(
        private InvitationRepository $invitations,
        private MemberDirectory $members,
        private MemberUserProvider $users,
        private CredentialPolicy $policy,
        private Transaction $transaction,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Locks the member before the invitation is accepted and reads the version of the credentials under that lock, so a
     * change that ends every login either ends this invitation first or finds the session with an older version.
     *
     * @throws LoginRefused invitation_ended for a secret that is unknown, used, expired or replaced, of a member who is
     *                      not active, or that an admin saw who is no active admin
     */
    public function accept(#[SensitiveParameter] string $secret): MemberUser
    {
        $hash = Invitation::hash($secret);
        $memberId = $this->invitations->memberInvitedWith($hash);
        if (null === $memberId) {
            throw new LoginRefused('unknown_invitation', problem: 'invitation_ended');
        }

        return $this->transaction->run(function () use ($hash, $memberId): MemberUser {
            $identity = $this->members->isActiveUntilCommit($memberId) ? $this->members->identity($memberId) : null;
            if (null === $identity) {
                throw new LoginRefused('member_inactive', $memberId, problem: 'invitation_ended');
            }

            $invitation = $this->invitations->bySecretHashForUpdate($hash);
            if (null === $invitation || !$this->isInTrustedHands($invitation) || !$invitation->accept($this->clock->now())) {
                throw new LoginRefused('invitation_ended', $memberId, problem: 'invitation_ended');
            }

            return $this->users->userOf($identity);
        });
    }

    /**
     * An admin who saw the link could log in as the member with it after losing their own access.
     */
    private function isInTrustedHands(Invitation $invitation): bool
    {
        $shownTo = $invitation->shownTo();
        if (null === $shownTo) {
            return true;
        }

        $identity = $this->members->identity($shownTo);

        return null !== $identity && $identity->active && $this->policy->maySeeInvitationLink(new Actor($identity->memberId, $identity->roles));
    }
}
