<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ResetMcpAllowed;

use App\Membership\Domain\Member;
use App\Membership\Domain\MemberRepository;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Symfony\Component\Uid\Uuid;

/**
 * Switches MCP off for every member the admin picked, so only the roles the association allows on MCP count.
 * Each member gets an audit entry of their own, as with a change one by one.
 */
#[WriteAction(authorization: 'member.reset_mcp_allowed', audit: 'member.changed')]
final readonly class ResetMcpAllowedHandler
{
    public function __construct(
        private MemberRepository $members,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
    ) {
    }

    public function __invoke(ResetMcpAllowed $input): ResetMcpAllowedOutput
    {
        $this->authorization->denyUnlessGranted('member.reset_mcp_allowed');

        return $this->transaction->run(function (): ResetMcpAllowedOutput {
            $picked = $this->picked($this->members->getManyForUpdate($this->pickedIds()));
            foreach ($picked as $member) {
                $member->allowMcp(false);
            }
            $this->members->updateMany($picked);

            foreach ($picked as $member) {
                $this->auditTrail->record(new AuditedAction('member.changed', 'member', $member->id(), [
                    'mcpAllowed' => ['old' => true, 'new' => false],
                ]));
            }

            return new ResetMcpAllowedOutput(membersReset: \count($picked));
        });
    }

    /**
     * @return list<Uuid>
     */
    private function pickedIds(): array
    {
        return \array_map(static fn(Member $member): Uuid => $member->id(), $this->picked($this->members->search()));
    }

    /**
     * @param list<Member> $members
     *
     * @return list<Member>
     */
    private function picked(array $members): array
    {
        return \array_values(\array_filter($members, static fn(Member $member): bool => $member->isMcpAllowed()));
    }
}
