<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\CodeAttempt;
use App\Identity\Domain\LoginChallenge;
use App\Identity\Domain\LoginChallengeRepository;
use App\Identity\Domain\LoginCode;
use App\Identity\Domain\LoginCodeHasher;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\Transaction;
use App\Shared\Infrastructure\Security\MemberUser;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Symfony\Component\Uid\Uuid;

/**
 * Checks a typed login code against its challenge, for a login (LoginCodeAuthenticator) or to confirm the member of a
 * session (ConfirmationAuthenticator), after the login throttling. The attempt is stored before the refusal, so a
 * wrong code counts even though the request fails. A code that is accepted ends the other open codes of its member.
 */
final readonly class LoginCodeCheck
{
    /** The format LoginChallenge::open() takes; anything else is unknown without asking the database. */
    private const string CHALLENGE_FORMAT = '/^[0-9a-f]{32}\z/';

    public function __construct(
        private LoginChallengeRepository $challenges,
        private LoginCodeHasher $codeHasher,
        private MemberDirectory $members,
        private MemberUserProvider $users,
        private Transaction $transaction,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws LoginRefused login_code_wrong with the attempts left, or login_code_ended for a challenge that is
     *                      unknown, used, expired, out of attempts or of a member who is no longer active
     */
    public function accept(string $challengeId, #[SensitiveParameter] string $typedCode): MemberUser
    {
        // Found for the right code only: the time of the extra query after a wrong one would tell of a member.
        $owner = 1 === \preg_match(self::CHALLENGE_FORMAT, $challengeId)
            ? $this->challenges->memberOpenedBy($challengeId, $this->codeHasher->hash($challengeId, LoginCode::typed($typedCode)))
            : null;
        [[$attempt, $memberId, $attemptsLeft], $user] = $this->transaction->run(function () use ($challengeId, $typedCode, $owner): array {
            $user = null === $owner ? null : $this->activeMember($owner);

            return [$this->attempt($challengeId, $typedCode), $user];
        });

        return match (true) {
            CodeAttempt::Wrong === $attempt => throw new LoginRefused('wrong_code', $memberId, problem: 'login_code_wrong', attemptsLeft: $attemptsLeft),
            CodeAttempt::Ended === $attempt => throw new LoginRefused(
                null === $memberId ? 'unknown_challenge' : 'code_ended',
                $memberId,
                problem: 'login_code_ended',
            ),
            null === $user => throw new LoginRefused('member_inactive', $memberId, problem: 'login_code_ended'),
            default => $user,
        };
    }

    /**
     * Locks the member before the code is accepted and reads the version of the credentials under that lock, so a change
     * that ends every login either ends this code first or finds the session with an older version.
     */
    private function activeMember(Uuid $memberId): ?MemberUser
    {
        $identity = $this->members->isActiveUntilCommit($memberId) ? $this->members->identity($memberId) : null;

        return null === $identity ? null : $this->users->userOf($identity);
    }

    /**
     * A challenge of another member or of an address without one ends alike and stays as it was, so a member learns
     * nothing about an address and uses up no code of another. Every refusal names the member of the session.
     *
     * @throws LoginRefused login_code_wrong with the attempts left, or login_code_ended for a challenge that is not
     *                      an open one of this member
     */
    public function confirm(MemberUser $user, string $challengeId, #[SensitiveParameter] string $typedCode): bool
    {
        [$attempt, , $attemptsLeft] = $this->attempt($challengeId, $typedCode, $user->memberId);

        return match ($attempt) {
            CodeAttempt::Accepted => true,
            CodeAttempt::Wrong => throw new LoginRefused('wrong_code', $user->memberId, problem: 'login_code_wrong', attemptsLeft: $attemptsLeft),
            CodeAttempt::Ended => throw new LoginRefused('no_open_code', $user->memberId, problem: 'login_code_ended'),
        };
    }

    /**
     * @param Uuid|null $onlyOf leaves a challenge that is not of this member alone
     *
     * @return array{CodeAttempt, Uuid|null, int} the outcome, the member of the challenge and the attempts left
     */
    private function attempt(string $challengeId, #[SensitiveParameter] string $typedCode, ?Uuid $onlyOf = null): array
    {
        if (1 !== \preg_match(self::CHALLENGE_FORMAT, $challengeId)) {
            return [CodeAttempt::Ended, null, 0];
        }

        $hash = $this->codeHasher->hash($challengeId, LoginCode::typed($typedCode));

        return $this->transaction->run(function () use ($challengeId, $hash, $onlyOf): array {
            $challenge = $this->challenges->forUpdate($challengeId);
            if (null === $challenge || null !== $onlyOf && true !== $challenge->memberId()?->equals($onlyOf)) {
                return [CodeAttempt::Ended, null, 0];
            }

            $now = $this->clock->now();
            $attempt = $challenge->attempt($hash, $now);
            $memberId = $challenge->memberId();
            if (CodeAttempt::Accepted === $attempt && null !== $memberId) {
                $this->endOtherCodes($challenge, $memberId, $now);
            }

            return [$attempt, $memberId, $challenge->attemptsLeft()];
        });
    }

    private function endOtherCodes(LoginChallenge $used, Uuid $memberId, DateTimeImmutable $now): void
    {
        foreach ($this->challenges->openOfMember($memberId, $now) as $open) {
            if ($open->id() === $used->id()) {
                continue;
            }

            $open->disarm();
        }
    }
}
