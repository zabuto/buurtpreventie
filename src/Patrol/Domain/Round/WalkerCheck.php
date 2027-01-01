<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\ActingMember;
use App\Shared\Domain\Actor;
use App\Shared\Domain\MemberDirectory;
use Symfony\Component\Uid\Uuid;

/**
 * Whether a member may join a round at the moment the round is locked. The voter answers before that, and an admin can
 * take a role away from the member, or from the coordinator who signs them up, or deactivate either of them while the
 * request waits for its lock.
 */
final readonly class WalkerCheck
{
    public function __construct(
        private MemberDirectory $members,
        private RoundPolicy $policy,
        private ActingMember $actingMember,
    ) {
    }

    /**
     * Locks the member, and the coordinator with them, so call it before locking a round, as MemberDirectory::isActiveUntilCommit() asks.
     *
     * @param Actor|null $actor whose own role counts only when they sign themselves up; a coordinator may sign up a
     *                          member without the role walker
     *
     * @throws MemberInactive
     * @throws AccessDenied
     */
    public function ensureMayJoin(Uuid $memberId, ?Actor $actor): void
    {
        $signsUpSomeoneElse = null !== $actor && !$actor->is($memberId);
        if ($signsUpSomeoneElse) {
            $this->actingMember->ensureKeepsRolesUntilCommit('participation.sign_up', $memberId);
        }
        if (!$this->members->isActiveUntilCommit($memberId)) {
            throw MemberInactive::forMember($memberId);
        }

        if (null === $actor || $signsUpSomeoneElse) {
            return;
        }

        $roles = $this->members->identity($memberId)->roles ?? [];
        if (!$this->policy->maySignUp(new Actor($memberId, $roles), $memberId)) {
            throw AccessDenied::forAction('participation.sign_up');
        }
    }
}
