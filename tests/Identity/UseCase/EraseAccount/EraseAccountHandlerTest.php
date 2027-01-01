<?php

declare(strict_types=1);

namespace App\Tests\Identity\UseCase\EraseAccount;

use App\Identity\Domain\Account;
use App\Identity\Domain\CodeAttempt;
use App\Identity\Domain\Invitation;
use App\Identity\Domain\LoginChallenge;
use App\Identity\UseCase\EraseAccount\EraseAccount;
use App\Identity\UseCase\EraseAccount\EraseAccountHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Tests\Identity\Fake\ApiTokenFixture;
use App\Tests\Identity\Fake\InMemoryAccountRepository;
use App\Tests\Identity\Fake\InMemoryApiTokenRepository;
use App\Tests\Identity\Fake\InMemoryInvitationRepository;
use App\Tests\Identity\Fake\InMemoryLoginChallengeRepository;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

final class EraseAccountHandlerTest extends TestCase
{
    private InMemoryAccountRepository $accounts;
    private InMemoryApiTokenRepository $tokens;
    private InMemoryInvitationRepository $invitations;
    private InMemoryLoginChallengeRepository $challenges;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private Uuid $jan;
    private Uuid $piet;

    #[Override]
    protected function setUp(): void
    {
        $this->accounts = new InMemoryAccountRepository();
        $this->tokens = new InMemoryApiTokenRepository();
        $this->invitations = new InMemoryInvitationRepository();
        $this->challenges = new InMemoryLoginChallengeRepository();
        $this->transaction = new ImmediateTransaction();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->jan = Uuid::v7();
        $this->piet = Uuid::v7();
        $this->logins($this->jan, 'a');
        $this->logins($this->piet, 'b');
    }

    #[Test]
    public function it_removes_everything_the_member_logged_in_with_and_nothing_of_another(): void
    {
        $this->handler()(new EraseAccount($this->jan->toRfc4122()));

        $this->assertSame([[0, 0, 0, 0], [1, 1, 1, 1]], [$this->numberOfLogins($this->jan), $this->numberOfLogins($this->piet)]);
    }

    /**
     * Whoever asked for the code would otherwise see that the address belonged to a member who was erased.
     */
    #[Test]
    public function it_leaves_an_open_login_code_like_that_of_an_address_without_a_member(): void
    {
        $this->handler()(new EraseAccount($this->jan->toRfc4122()));

        $challenge = $this->challenges->forUpdate(\str_repeat('a', 32));
        $this->assertSame(
            [CodeAttempt::Wrong, 4, null],
            [
                $challenge?->attempt('hash', new DateTimeImmutable('2026-11-15T12:31:00+00:00')),
                $challenge?->attemptsLeft(),
                $challenge?->memberId(),
            ],
        );
    }

    #[Test]
    public function it_records_the_erasure(): void
    {
        $this->handler()(new EraseAccount($this->jan->toRfc4122()));

        $this->assertEquals([new AuditedAction('account.erased', 'member', $this->jan)], $this->auditTrail->recorded);
    }

    #[Test]
    public function it_removes_nothing_when_access_is_denied(): void
    {
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)(new EraseAccount($this->jan->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertEquals([['account.erase', $this->jan]], $authorization->asked);
        $this->assertSame([1, 1, 1, 1], $this->numberOfLogins($this->jan));
    }

    private function logins(Uuid $memberId, string $digit): void
    {
        $now = new DateTimeImmutable('2026-11-15T12:00:00+00:00');
        $this->accounts->add(Account::open($memberId));
        ApiTokenFixture::stored($this->tokens, $memberId);
        $this->invitations->add(Invitation::issue($memberId, 'bpi_' . \str_repeat($digit, 64), $now));
        $this->challenges->add(LoginChallenge::open(\str_repeat($digit, 32), $memberId, 'hash', $now));
    }

    /**
     * @return list<int> accounts, tokens, invitations and login codes
     */
    private function numberOfLogins(Uuid $memberId): array
    {
        return [
            null === $this->accounts->ofMember($memberId) ? 0 : 1,
            \count($this->tokens->ofMember($memberId)),
            \count(\array_filter($this->invitations->all(), static fn(Invitation $invitation): bool => $invitation->memberId()->equals($memberId))),
            \count(\array_filter(
                $this->challenges->all(),
                static fn(LoginChallenge $challenge): bool => true === $challenge->memberId()?->equals($memberId),
            )),
        ];
    }

    private function handler(?FakeAuthorization $authorization = null): EraseAccountHandler
    {
        return new EraseAccountHandler(
            $this->accounts,
            $this->tokens,
            $this->invitations,
            $this->challenges,
            $authorization ?? FakeAuthorization::granting(),
            $this->auditTrail,
            $this->transaction,
            new MockClock('2026-11-15T12:30:00+00:00'),
        );
    }
}
