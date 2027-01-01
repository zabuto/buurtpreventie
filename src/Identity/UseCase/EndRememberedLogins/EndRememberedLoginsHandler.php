<?php

declare(strict_types=1);

namespace App\Identity\UseCase\EndRememberedLogins;

use App\Identity\Domain\Account;
use App\Identity\Domain\AccountRepository;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Ends every session and "stay logged in" of a member, on every device; the password stays.
 */
#[WriteAction(authorization: 'account.end_remembered_logins', audit: 'account.remembered_logins_ended')]
final readonly class EndRememberedLoginsHandler
{
    public function __construct(
        private AccountRepository $accounts,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(EndRememberedLogins $input): void
    {
        $memberId = Uuid::fromString($input->memberId);
        $this->authorization->denyUnlessGranted('account.end_remembered_logins', $memberId);

        $this->transaction->run(function () use ($memberId): void {
            $account = $this->accounts->ofMember($memberId);
            if (null === $account) {
                // Without a version on the account, a first login accepted at the same moment would stay.
                $account = Account::open($memberId);
                $this->accounts->add($account);
            }

            $account->endRememberedLogins($this->clock->now());
            $this->auditTrail->record(new AuditedAction('account.remembered_logins_ended', 'member', $memberId));
        });
    }
}
