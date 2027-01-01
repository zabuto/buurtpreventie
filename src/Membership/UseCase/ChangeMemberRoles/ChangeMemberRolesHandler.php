<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ChangeMemberRoles;

use App\Membership\Domain\LastAdminGuard;
use App\Membership\Domain\Member;
use App\Patrol\UseCase\WithdrawMemberFromUpcomingRounds\WithdrawMemberFromUpcomingRounds;
use App\Patrol\UseCase\WithdrawMemberFromUpcomingRounds\WithdrawMemberFromUpcomingRoundsHandler;
use App\Shared\Domain\ActingMember;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\ReauthenticationRequired;
use App\Shared\Domain\RecentAuthentication;
use App\Shared\Domain\Role;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Symfony\Component\Uid\Uuid;

/**
 * A member who loses the role walker leaves every round that has not started, in the same transaction: without the role
 * they cannot withdraw themselves.
 */
#[WriteAction(authorization: 'member.change_roles', audit: 'member.roles_changed')]
final readonly class ChangeMemberRolesHandler
{
    public function __construct(
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private LastAdminGuard $lastAdminGuard,
        private RecentAuthentication $recentAuthentication,
        private WithdrawMemberFromUpcomingRoundsHandler $withdrawFromUpcomingRounds,
        private ActingMember $actingMember,
    ) {
    }

    public function __invoke(ChangeMemberRoles $input): void
    {
        $this->transaction->run(function () use ($input): void {
            $member = $this->lastAdminGuard->memberForUpdate(Uuid::fromString($input->memberId));
            $this->actingMember->ensureKeepsRolesUntilCommit('member.change_roles', $member->id());
            $this->authorization->denyUnlessGranted('member.change_roles', $member);
            if (!$this->recentAuthentication->isRecent()) {
                throw ReauthenticationRequired::forAction('member.change_roles');
            }

            $roles = \array_map(Role::from(...), $input->roles);
            if (!\in_array(Role::Admin, $roles, strict: true)) {
                $this->lastAdminGuard->refuseToLose($member);
            }

            $before = $member->roles();
            $old = self::roles($member);
            $wasWalker = $member->hasRole(Role::Walker);
            $member->changeRoles($roles);
            if (self::areSame($before, $member->roles())) {
                return;
            }
            $this->auditTrail->record(new AuditedAction('member.roles_changed', 'member', $member->id(), [
                'roles' => ['old' => $old, 'new' => self::roles($member)],
            ]));

            if ($wasWalker && !$member->hasRole(Role::Walker)) {
                ($this->withdrawFromUpcomingRounds)(new WithdrawMemberFromUpcomingRounds($input->memberId));
            }
        });
    }

    /**
     * The order of the roles means nothing.
     *
     * @param list<Role> $before
     * @param list<Role> $after
     */
    private static function areSame(array $before, array $after): bool
    {
        return \count($before) === \count($after) && \array_all($after, static fn(Role $role): bool => \in_array($role, $before, strict: true));
    }

    private static function roles(Member $member): string
    {
        return \implode(',', \array_map(static fn(Role $role): string => $role->value, $member->roles()));
    }
}
