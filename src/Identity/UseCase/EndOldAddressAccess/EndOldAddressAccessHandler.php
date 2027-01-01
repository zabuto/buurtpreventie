<?php

declare(strict_types=1);

namespace App\Identity\UseCase\EndOldAddressAccess;

use App\Identity\Domain\Account;
use App\Identity\Domain\AccountRepository;
use App\Identity\UseCase\EndMailedLogins\EndMailedLogins;
use App\Identity\UseCase\EndMailedLogins\EndMailedLoginsHandler;
use App\Identity\UseCase\RevokeMemberApiTokens\RevokeMemberApiTokens;
use App\Identity\UseCase\RevokeMemberApiTokens\RevokeMemberApiTokensHandler;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Ends every way in that someone at the old email address of a member can have: what was mailed there, sessions,
 * "stay logged in", the password and the API tokens. The member logs in with a code to the new address. Admins who
 * change their own address keep what is theirs: they proved who they are with a recent login, and a typing error by
 * the only admin would otherwise leave nobody to correct it.
 */
#[WriteAction(authorization: 'account.end_old_address_access', audit: 'account.old_address_access_ended')]
final readonly class EndOldAddressAccessHandler
{
    public function __construct(
        private AccountRepository $accounts,
        private EndMailedLoginsHandler $endMailedLogins,
        private RevokeMemberApiTokensHandler $revokeApiTokens,
        private Authorization $authorization,
        private ExecutionContext $executionContext,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(EndOldAddressAccess $input): void
    {
        $memberId = Uuid::fromString($input->memberId);
        $this->authorization->denyUnlessGranted('account.end_old_address_access', $memberId);

        $this->transaction->run(function () use ($input, $memberId): void {
            ($this->endMailedLogins)(new EndMailedLogins($input->memberId));
            if (true === $this->executionContext->actor()?->is($memberId)) {
                return;
            }

            ($this->revokeApiTokens)(new RevokeMemberApiTokens($input->memberId));
            $account = $this->accounts->ofMember($memberId);
            if (null === $account) {
                // Without a version on the account, a first login accepted at the same moment would stay.
                $account = Account::open($memberId);
                $this->accounts->add($account);
            }

            $account->endAccess($this->clock->now());
            $this->auditTrail->record(new AuditedAction('account.old_address_access_ended', 'member', $memberId));
        });
    }
}
