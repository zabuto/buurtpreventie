<?php

declare(strict_types=1);

namespace App\Tests\Membership\UseCase\DeactivateMember;

use App\Identity\Domain\Account;
use App\Identity\Domain\CodeAttempt;
use App\Identity\Domain\Invitation;
use App\Identity\Domain\LoginChallenge;
use App\Identity\UseCase\EndMailedLogins\EndMailedLoginsHandler;
use App\Identity\UseCase\EndRememberedLogins\EndRememberedLoginsHandler;
use App\Identity\UseCase\RevokeMemberApiTokens\RevokeMemberApiTokensHandler;
use App\Membership\Domain\LastAdmin;
use App\Membership\Domain\LastAdminGuard;
use App\Membership\Domain\Member;
use App\Membership\UseCase\DeactivateMember\DeactivateMember;
use App\Membership\UseCase\DeactivateMember\DeactivateMemberHandler;
use App\Patrol\Domain\Round\Round;
use App\Patrol\UseCase\WithdrawMemberFromUpcomingRounds\WithdrawMemberFromUpcomingRoundsHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Role;
use App\Tests\Identity\Fake\ApiTokenFixture;
use App\Tests\Identity\Fake\InMemoryAccountRepository;
use App\Tests\Identity\Fake\InMemoryApiTokenRepository;
use App\Tests\Identity\Fake\InMemoryInvitationRepository;
use App\Tests\Identity\Fake\InMemoryLoginChallengeRepository;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Patrol\Domain\Round\RoundFixture;
use App\Tests\Patrol\Fake\InMemoryRoundRepository;
use App\Tests\Shared\Fake\FakeActingMember;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use App\Tests\Shared\Fake\RecordingNotifier;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

/**
 * Runs the Patrol and Identity handlers it calls for real, with in-memory storage, so the test sees the member leave
 * the round and the token stop working.
 */
final class DeactivateMemberHandlerTest extends TestCase
{
    private const string NOW = '2026-11-15T12:00:00+00:00';

    private InMemoryMemberRepository $members;
    private InMemoryRoundRepository $rounds;
    private InMemoryApiTokenRepository $tokens;
    private InMemoryAccountRepository $accounts;
    private InMemoryInvitationRepository $invitations;
    private InMemoryLoginChallengeRepository $challenges;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private FakeActingMember $actingMember;
    private Member $jan;

    #[Override]
    protected function setUp(): void
    {
        $this->members = new InMemoryMemberRepository();
        $this->rounds = new InMemoryRoundRepository();
        $this->tokens = new InMemoryApiTokenRepository();
        $this->accounts = new InMemoryAccountRepository();
        $this->invitations = new InMemoryInvitationRepository();
        $this->challenges = new InMemoryLoginChallengeRepository();
        $this->transaction = new ImmediateTransaction();
        $this->actingMember = FakeActingMember::keepingTheirRoles();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->jan = MemberFixture::stored($this->members, 'jan@example.org', 'Jan Bakker', 'Jan B.');
    }

    #[Test]
    public function it_deactivates_the_member(): void
    {
        $this->handler()(new DeactivateMember($this->jan->id()->toRfc4122()));

        $this->assertFalse($this->jan->isActive());
    }

    #[Test]
    public function it_records_nothing_for_a_member_who_is_inactive(): void
    {
        $this->jan->deactivate();

        $this->handler()(new DeactivateMember($this->jan->id()->toRfc4122()));

        $this->assertSame([false, []], [$this->jan->isActive(), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_withdraws_the_member_from_rounds_that_have_not_started(): void
    {
        $round = $this->upcomingRoundWithJan();

        $this->handler()(new DeactivateMember($this->jan->id()->toRfc4122()));

        $this->assertFalse($round->isSignedUp($this->jan->id()));
    }

    #[Test]
    public function it_revokes_every_token_of_the_member(): void
    {
        $token = ApiTokenFixture::stored($this->tokens, $this->jan->id());

        $this->handler()(new DeactivateMember($this->jan->id()->toRfc4122()));

        $this->assertEquals(new DateTimeImmutable(self::NOW), $token->revokedAt());
    }

    /**
     * Otherwise a reactivation would bring back a login on a device or in a mailbox that is no longer the member's.
     */
    #[Test]
    public function it_ends_every_login_of_the_member_but_keeps_the_password(): void
    {
        $now = new DateTimeImmutable(self::NOW);
        $account = Account::open($this->jan->id());
        $account->changePassword('hash', new DateTimeImmutable('2026-11-01T12:00:00+00:00'));
        $this->accounts->add($account);
        $invitation = Invitation::issue($this->jan->id(), 'bpi_' . \str_repeat('a', 64), new DateTimeImmutable('2026-11-15T10:00:00+00:00'));
        $this->invitations->add($invitation);
        $code = LoginChallenge::open(\str_repeat('a', 32), $this->jan->id(), 'hash', new DateTimeImmutable('2026-11-15T11:30:00+00:00'));
        $this->challenges->add($code);

        $this->handler()(new DeactivateMember($this->jan->id()->toRfc4122()));

        $this->assertEquals($now, $account->credentialsChangedAt());
        $this->assertSame(
            [false, CodeAttempt::Wrong, 'hash'],
            [$invitation->isOpenAt($now), $code->attempt('hash', $now), $account->passwordHash()],
        );
    }

    #[Test]
    public function it_runs_each_consequence_inside_its_own_transaction(): void
    {
        $this->handler()(new DeactivateMember($this->jan->id()->toRfc4122()));

        $this->assertSame([1, 2, 2, 2, 2], $this->transaction->depths);
    }

    #[Test]
    public function it_records_the_deactivation_the_withdrawal_and_the_revocation(): void
    {
        $round = $this->upcomingRoundWithJan();
        $token = ApiTokenFixture::stored($this->tokens, $this->jan->id());

        $this->handler()(new DeactivateMember($this->jan->id()->toRfc4122()));

        $this->assertEquals(
            [
                new AuditedAction('member.deactivated', 'member', $this->jan->id()),
                new AuditedAction('participation.withdrawn_automatically', 'round', $round->id(), [
                    'walker' => ['old' => $this->jan->id()->toRfc4122(), 'new' => null],
                ]),
                new AuditedAction('api_token.revoked', 'api_token', $token->id()),
                new AuditedAction('account.remembered_logins_ended', 'member', $this->jan->id()),
            ],
            $this->auditTrail->recorded,
        );
    }

    #[Test]
    public function it_changes_nothing_when_access_is_denied(): void
    {
        $round = $this->upcomingRoundWithJan();
        $token = ApiTokenFixture::stored($this->tokens, $this->jan->id());
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)(new DeactivateMember($this->jan->id()->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['member.deactivate', $this->jan]], $authorization->asked);
        $this->assertSame(
            [true, true, null, []],
            [$this->jan->isActive(), $round->isSignedUp($this->jan->id()), $token->revokedAt(), $this->auditTrail->recorded],
        );
    }

    #[Test]
    public function it_changes_nothing_once_the_acting_member_lost_a_role(): void
    {
        $this->actingMember = FakeActingMember::losingARole();
        $round = $this->upcomingRoundWithJan();
        $token = ApiTokenFixture::stored($this->tokens, $this->jan->id());

        $refusal = null;
        try {
            $this->handler()(new DeactivateMember($this->jan->id()->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['member.deactivate', $this->jan->id()->toRfc4122()]], $this->actingMember->asked);
        $this->assertSame(
            [true, true, null, []],
            [$this->jan->isActive(), $round->isSignedUp($this->jan->id()), $token->revokedAt(), $this->auditTrail->recorded],
        );
    }

    private function upcomingRoundWithJan(): Round
    {
        $round = RoundFixture::withWalkers($this->jan->id(), 2);
        $this->rounds->add($round);

        return $round;
    }

    #[Test]
    public function it_refuses_to_deactivate_the_last_admin(): void
    {
        $this->jan->changeRoles([Role::Admin]);

        $refusal = null;
        try {
            $this->handler()(new DeactivateMember($this->jan->id()->toRfc4122()));
        } catch (LastAdmin $exception) {
            $refusal = $exception;
        }

        $this->assertEquals(LastAdmin::forMember($this->jan->id()), $refusal);
        $this->assertSame([false, []], [!$this->jan->isActive(), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_deactivates_an_admin_when_another_active_admin_remains(): void
    {
        $this->jan->changeRoles([Role::Admin]);
        MemberFixture::stored($this->members, 'piet@example.org', 'Piet de Vries', 'Piet V.', [Role::Admin]);

        $this->handler()(new DeactivateMember($this->jan->id()->toRfc4122()));

        $this->assertTrue(!$this->jan->isActive());
    }

    private function handler(?FakeAuthorization $authorization = null): DeactivateMemberHandler
    {
        $authorization ??= FakeAuthorization::granting();
        $clock = new MockClock(self::NOW);

        return new DeactivateMemberHandler(
            $authorization,
            $this->auditTrail,
            $this->transaction,
            new LastAdminGuard($this->members),
            new WithdrawMemberFromUpcomingRoundsHandler(
                $this->rounds,
                $authorization,
                $this->auditTrail,
                new RecordingNotifier(),
                $this->transaction,
                $clock,
            ),
            new RevokeMemberApiTokensHandler($this->tokens, $authorization, $this->auditTrail, $this->transaction, $clock),
            new EndMailedLoginsHandler($this->invitations, $this->challenges, $authorization, $this->auditTrail, $this->transaction, $clock),
            new EndRememberedLoginsHandler($this->accounts, $authorization, $this->auditTrail, $this->transaction, $clock),
            $this->actingMember,
        );
    }
}
