<?php

declare(strict_types=1);

namespace App\Identity\UseCase\RequestLoginCode;

use App\Identity\Domain\LoginChallenge;
use App\Identity\Domain\LoginChallengeRepository;
use App\Identity\Domain\LoginCode;
use App\Identity\Domain\LoginCodeGenerator;
use App\Identity\Domain\LoginCodeHasher;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditKind;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\Deferral;
use App\Shared\Domain\EmailAddress;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\Notification;
use App\Shared\Domain\Notifier;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Symfony\Component\Uid\Uuid;

/**
 * Mails an active member a login code. An earlier code keeps working, because anyone can ask for one for an address and
 * would otherwise end the code the member is about to type. An unknown address or inactive member gets a challenge too,
 * which no code opens, so the answer never tells whether an address belongs to a member. Every challenge is stored
 * without a member before the answer leaves. The address is looked up after that, so neither the time of the answer nor
 * an early attempt at the code tells of a member; a failure there is logged only.
 */
#[WriteAction(authorization: 'account.request_login_code', audit: 'account.login_code_requested')]
final readonly class RequestLoginCodeHandler
{
    public function __construct(
        private MemberDirectory $members,
        private LoginChallengeRepository $challenges,
        private LoginCodeGenerator $codeGenerator,
        private LoginCodeHasher $codeHasher,
        private Notifier $notifier,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private Deferral $deferral,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(RequestLoginCode $input): RequestLoginCodeOutput
    {
        $this->authorization->denyUnlessGranted('account.request_login_code');
        $email = EmailAddress::fromString($input->email);

        $challengeId = $this->codeGenerator->newChallengeId();
        $code = $this->codeGenerator->newCode();
        $codeHash = $this->codeHasher->hash($challengeId, $code);
        $now = $this->clock->now();
        $this->transaction->run(fn() => $this->challenges->add(LoginChallenge::open($challengeId, null, $codeHash, $now)));
        $this->deferral->defer('account.request_login_code', fn() => $this->bindAndMail($challengeId, $code, $email));

        return new RequestLoginCodeOutput($challengeId);
    }

    private function bindAndMail(string $challengeId, #[SensitiveParameter] string $code, EmailAddress $email): void
    {
        $memberId = $this->members->identityByEmail($email)?->memberId;
        if (null === $memberId) {
            return;
        }

        $this->transaction->run(function () use ($email, $memberId, $challengeId, $code): void {
            if (!$this->keepsAddressUntilCommit($memberId, $email)) {
                return;
            }

            $this->challenges->forUpdate($challengeId)?->bindTo($memberId);
            $this->auditTrail->record(new AuditedAction('account.login_code_requested', 'member', $memberId, kind: AuditKind::Login));
            $this->notifier->send(new Notification($memberId, 'account.login_code', [
                'code' => LoginCode::shown($code),
                'minutes' => LoginChallenge::VALIDITY_IN_MINUTES,
            ]));
        });
    }

    /**
     * Locks the member before the address is read, so a change of address that runs at the same time ends this code or
     * is seen here.
     */
    private function keepsAddressUntilCommit(Uuid $memberId, EmailAddress $email): bool
    {
        return (
            $this->members->isActiveUntilCommit($memberId)
                && true === $this->members->identityByEmail($email)?->memberId->equals($memberId)
        );
    }
}
