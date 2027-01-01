<?php

declare(strict_types=1);

namespace App\Identity\UseCase\EraseAccount;

use App\Identity\Domain\AccountRepository;
use App\Identity\Domain\ApiTokenRepository;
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
 * Removes everything a member logged in with: password, API tokens with their names, invitations and login codes. A
 * login code that is open stays, without the member, until it expires: whoever asked for it would otherwise see that
 * the address belonged to one.
 */
#[WriteAction(authorization: 'account.erase', audit: 'account.erased')]
final readonly class EraseAccountHandler
{
    public function __construct(
        private AccountRepository $accounts,
        private ApiTokenRepository $tokens,
        private InvitationRepository $invitations,
        private LoginChallengeRepository $challenges,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(EraseAccount $input): void
    {
        $memberId = Uuid::fromString($input->memberId);
        $this->authorization->denyUnlessGranted('account.erase', $memberId);

        $this->transaction->run(function () use ($memberId): void {
            $this->accounts->removeOf($memberId);
            $this->tokens->removeAllOf($memberId);
            $this->invitations->removeAllOf($memberId);
            $now = $this->clock->now();
            $this->challenges->removeEndedOf($memberId, $now);
            foreach ($this->challenges->openOfMember($memberId, $now) as $challenge) {
                $challenge->disarm();
            }

            $this->auditTrail->record(new AuditedAction('account.erased', 'member', $memberId));
        });
    }
}
