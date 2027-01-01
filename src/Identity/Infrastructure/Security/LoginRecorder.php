<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\Account;
use App\Identity\Domain\AccountRepository;
use App\Identity\Domain\InvitationRepository;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditKind;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Deferral;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\Transaction;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\Uid\Uuid;

/**
 * Records a login and a failed attempt on a known member in the audit log, with the way the member tried and the IP
 * address shortened (the last byte of IPv4, the last 80 bits of IPv6): enough to spot a pattern, not to trace a
 * person.
 */
final readonly class LoginRecorder
{
    private const int BLANKED_IPV4_BYTES = 1;
    private const int BLANKED_IPV6_BYTES = 10;

    public function __construct(
        private AccountRepository $accounts,
        private InvitationRepository $invitations,
        private MemberDirectory $members,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private Deferral $deferral,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Runs once the member is in the token storage, so the entry names the member as actor. A member who never set a
     * password gets an account here, so the first login is known however the member logged in. The login ends every open
     * invitation, as a member with a way in needs none. A member deactivated or erased while the login waited gets no
     * entry and no account: the next request refuses the session.
     */
    public function loggedIn(Uuid $memberId, ?string $ip, LoginMethod $method): void
    {
        $this->transaction->run(function () use ($memberId, $ip, $method): void {
            // Locks the member, as sending an invitation does, so one sent at the same moment is seen here.
            if (!$this->members->isActiveUntilCommit($memberId)) {
                return;
            }

            $now = $this->clock->now();
            $account = $this->accounts->ofMember($memberId);
            if (null === $account) {
                $account = Account::open($memberId);
                $this->accounts->add($account);
            }

            $account->recordLogin($now);
            foreach ($this->invitations->openOfMember($memberId, $now) as $invitation) {
                $invitation->end($now);
            }

            $this->auditTrail->record(self::action('account.logged_in', $memberId, $ip, $method));
        });
    }

    /**
     * Nobody proved who made the attempt, so the entry names no actor. It waits until the answer has left, because an
     * attempt on an unknown address leaves none and would otherwise be answered sooner.
     */
    public function failed(Uuid $memberId, ?string $ip, LoginMethod $method): void
    {
        $record = function () use ($memberId, $ip, $method): void {
            $this->auditTrail->record(self::action('account.login_failed', $memberId, $ip, $method));
        };

        $this->deferral->defer('account.login_failed', fn() => $this->transaction->run($record));
    }

    private static function action(string $action, Uuid $memberId, ?string $ip, LoginMethod $method): AuditedAction
    {
        return new AuditedAction(
            $action,
            'member',
            $memberId,
            [
                'ip' => ['old' => null, 'new' => null === $ip ? null : IpUtils::anonymize($ip, self::BLANKED_IPV4_BYTES, self::BLANKED_IPV6_BYTES)],
                'method' => ['old' => null, 'new' => $method->value],
            ],
            AuditKind::Login,
        );
    }
}
