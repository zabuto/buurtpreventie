<?php

declare(strict_types=1);

namespace App\Tests\Identity\UseCase\EndMailedLogins;

use App\Identity\Domain\CodeAttempt;
use App\Identity\Domain\Invitation;
use App\Identity\Domain\LoginChallenge;
use App\Identity\UseCase\EndMailedLogins\EndMailedLogins;
use App\Identity\UseCase\EndMailedLogins\EndMailedLoginsHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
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

final class EndMailedLoginsHandlerTest extends TestCase
{
    private const string NOW = '2026-11-15T12:00:00+00:00';

    private InMemoryInvitationRepository $invitations;
    private InMemoryLoginChallengeRepository $challenges;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private Uuid $memberId;

    #[Override]
    protected function setUp(): void
    {
        $this->invitations = new InMemoryInvitationRepository();
        $this->challenges = new InMemoryLoginChallengeRepository();
        $this->transaction = new ImmediateTransaction();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->memberId = Uuid::v7();
    }

    #[Test]
    public function it_ends_the_invitations_and_login_codes_of_the_member_and_no_other(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $invitation = $this->invitation($this->memberId, 'a');
        $code = $this->code($this->memberId, 'a');
        $otherInvitation = $this->invitation(Uuid::v7(), 'b');
        $otherCode = $this->code(Uuid::v7(), 'b');

        $this->handler()(new EndMailedLogins($this->memberId->toRfc4122()));

        $this->assertSame(
            [false, CodeAttempt::Wrong, true, CodeAttempt::Accepted],
            [
                $invitation->accept($now),
                $code->attempt('hash', $now),
                $otherInvitation->accept($now),
                $otherCode->attempt('hash', $now),
            ],
        );
    }

    #[Test]
    public function it_records_once_that_they_ended(): void
    {
        $this->invitation($this->memberId, 'a');
        $this->code($this->memberId, 'a');

        $this->handler()(new EndMailedLogins($this->memberId->toRfc4122()));

        $this->assertEquals(
            [new AuditedAction('account.mailed_logins_ended', 'member', $this->memberId)],
            $this->auditTrail->recorded,
        );
    }

    #[Test]
    public function it_records_nothing_for_a_member_without_any(): void
    {
        $this->handler()(new EndMailedLogins($this->memberId->toRfc4122()));

        $this->assertSame([], $this->auditTrail->recorded);
    }

    #[Test]
    public function it_ends_nothing_when_access_is_denied(): void
    {
        $invitation = $this->invitation($this->memberId, 'a');
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)(new EndMailedLogins($this->memberId->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertEquals([['account.end_mailed_logins', $this->memberId]], $authorization->asked);
        $this->assertTrue($invitation->isOpenAt(new DateTimeImmutable(self::NOW)));
    }

    private function invitation(Uuid $memberId, string $digit): Invitation
    {
        $invitation = Invitation::issue($memberId, 'bpi_' . \str_repeat($digit, 64), new DateTimeImmutable('2026-11-15T10:00:00+00:00'));
        $this->invitations->add($invitation);

        return $invitation;
    }

    private function code(Uuid $memberId, string $digit): LoginChallenge
    {
        $challenge = LoginChallenge::open(\str_repeat($digit, 32), $memberId, 'hash', new DateTimeImmutable('2026-11-15T11:30:00+00:00'));
        $this->challenges->add($challenge);

        return $challenge;
    }

    private function handler(?FakeAuthorization $authorization = null): EndMailedLoginsHandler
    {
        return new EndMailedLoginsHandler(
            $this->invitations,
            $this->challenges,
            $authorization ?? FakeAuthorization::granting(),
            $this->auditTrail,
            $this->transaction,
            new MockClock(self::NOW),
        );
    }
}
