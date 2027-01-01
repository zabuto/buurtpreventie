<?php

declare(strict_types=1);

namespace App\Membership\Infrastructure;

use App\Membership\Domain\Member;
use App\Membership\Domain\MemberRepository;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\ActingMember;
use App\Shared\Domain\Actor;
use App\Shared\Domain\ExecutionContext;
use Override;
use Symfony\Component\Uid\Uuid;

final readonly class RepositoryActingMember implements ActingMember
{
    public function __construct(
        private MemberRepository $members,
        private ExecutionContext $executionContext,
    ) {
    }

    #[Override]
    public function ensureKeepsRolesUntilCommit(string $action, ?Uuid $subject = null): void
    {
        $actor = $this->executionContext->actor();
        if (null === $actor) {
            return;
        }

        $ids = null === $subject || $actor->is($subject) ? [$actor->memberId] : [$actor->memberId, $subject];
        foreach ($this->members->getManyForUpdate($ids) as $member) {
            if ($actor->is($member->id()) && self::keepsRoles($member, $actor)) {
                return;
            }
        }

        throw AccessDenied::forAction($action);
    }

    private static function keepsRoles(Member $member, Actor $actor): bool
    {
        return $member->isActive() && \array_all($actor->roles, $member->hasRole(...));
    }
}
