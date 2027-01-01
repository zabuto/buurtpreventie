<?php

declare(strict_types=1);

namespace App\Tests\Identity\UseCase\EndOldAddressAccess;

use App\Identity\Domain\Account;
use App\Identity\Domain\Invitation;
use App\Identity\UseCase\EndMailedLogins\EndMailedLoginsHandler;
use App\Identity\UseCase\EndOldAddressAccess\EndOldAddressAccess;
use App\Identity\UseCase\EndOldAddressAccess\EndOldAddressAccessHandler;
use App\Identity\UseCase\RevokeMemberApiTokens\RevokeMemberApiTokensHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\Actor;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Role;
use App\Tests\Identity\Fake\ApiTokenFixture;
use App\Tests\Identity\Fake\InMemoryAccountRepository;
use App\Tests\Identity\Fake\InMemoryApiTokenRepository;
use App\Tests\Identity\Fake\InMemoryInvitationRepository;
use App\Tests\Identity\Fake\InMemoryLoginChallengeRepository;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\FixedExecutionContext;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

final class EndOldAddressAccessHandlerTest extends TestCase
{
    private const string NOW = '2026-11-15T12:00:00+00:00';
    private const string PASSWORD_SET_AT = '2026-11-01T12:00:00+00:00';

    private InMemoryAccountRepository $accounts;
    private InMemoryApiTokenRepository $tokens;
    private InMemoryInvitationRepository $invitations;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private Uuid $memberId;

    #[Override]
    protected function setUp(): void
    {
        $this->accounts = new InMemoryAccountRepository();
        $this->tokens = new InMemoryApiTokenRepository();
        $this->invitations = new InMemoryInvitationRepository();
        $this->transaction = new ImmediateTransaction();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->memberId = Uuid::v7();
    }

    /**
     * A new moment in credentialsChangedAt ends every session and "stay logged in" cookie.
     */
    #[Test]
    public function it_ends_the_sessions_password_and_tokens_of_the_member_and_no_other(): void
    {
        $account = $this->account($this->memberId);
        $token = ApiTokenFixture::stored($this->tokens, $this->memberId);
        $other = $this->account(Uuid::v7());
        $otherToken = ApiTokenFixture::stored($this->tokens, $other->memberId());

        $this->handler()(new EndOldAddressAccess($this->memberId->toRfc4122()));

        $this->assertEquals(
            [null, new DateTimeImmutable(self::NOW), new DateTimeImmutable('2026-11-15T12:00:00.5+00:00')],
            [$account->passwordHash(), $account->credentialsChangedAt(), $token->revokedAt()],
        );
        $this->assertEquals(
            ['hash', new DateTimeImmutable(self::PASSWORD_SET_AT), null],
            [$other->passwordHash(), $other->credentialsChangedAt(), $otherToken->revokedAt()],
        );
    }

    #[Test]
    public function it_records_the_end_of_the_tokens_and_of_the_access(): void
    {
        $this->account($this->memberId);
        $token = ApiTokenFixture::stored($this->tokens, $this->memberId);

        $this->handler()(new EndOldAddressAccess($this->memberId->toRfc4122()));

        $this->assertEquals(
            [
                new AuditedAction('api_token.revoked', 'api_token', $token->id()),
                new AuditedAction('account.old_address_access_ended', 'member', $this->memberId),
            ],
            $this->auditTrail->recorded,
        );
    }

    /**
     * The account holds the new version, so a first login that started before it ends as well.
     */
    #[Test]
    public function it_ends_the_invitation_and_a_first_login_in_progress_of_a_member_who_never_logged_in(): void
    {
        $invitation = $this->invitation();

        $this->handler()(new EndOldAddressAccess($this->memberId->toRfc4122()));

        $this->assertFalse($invitation->isOpenAt(new DateTimeImmutable('2026-11-15T12:00:01+00:00')));
        $this->assertEquals(new DateTimeImmutable(self::NOW), $this->accounts->ofMember($this->memberId)?->credentialsChangedAt());
        $this->assertEquals(
            [
                new AuditedAction('account.mailed_logins_ended', 'member', $this->memberId),
                new AuditedAction('account.old_address_access_ended', 'member', $this->memberId),
            ],
            $this->auditTrail->recorded,
        );
    }

    /**
     * The admin proved who they are with a recent login; without this, a typing error in the address of the only admin
     * would leave nobody who can correct it.
     */
    #[Test]
    public function it_ends_only_what_was_mailed_when_admins_change_their_own_address(): void
    {
        $account = $this->account($this->memberId);
        $token = ApiTokenFixture::stored($this->tokens, $this->memberId);
        $invitation = $this->invitation();

        $this->handler(actorId: $this->memberId)(new EndOldAddressAccess($this->memberId->toRfc4122()));

        $this->assertEquals(
            [false, 'hash', new DateTimeImmutable(self::PASSWORD_SET_AT), null],
            [
                $invitation->isOpenAt(new DateTimeImmutable('2026-11-15T12:00:01+00:00')),
                $account->passwordHash(),
                $account->credentialsChangedAt(),
                $token->revokedAt(),
            ],
        );
    }

    #[Test]
    public function it_ends_nothing_when_access_is_denied(): void
    {
        $account = $this->account($this->memberId);
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)(new EndOldAddressAccess($this->memberId->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertEquals([['account.end_old_address_access', $this->memberId]], $authorization->asked);
        $this->assertSame('hash', $account->passwordHash());
    }

    private function account(Uuid $memberId): Account
    {
        $account = Account::open($memberId);
        $account->changePassword('hash', new DateTimeImmutable(self::PASSWORD_SET_AT));
        $this->accounts->add($account);

        return $account;
    }

    private function invitation(): Invitation
    {
        $invitation = Invitation::issue($this->memberId, 'bpi_' . \str_repeat('a', 64), new DateTimeImmutable('2026-11-15T10:00:00+00:00'));
        $this->invitations->add($invitation);

        return $invitation;
    }

    private function handler(?FakeAuthorization $authorization = null, ?Uuid $actorId = null): EndOldAddressAccessHandler
    {
        $authorization ??= FakeAuthorization::granting();
        $clock = new MockClock('2026-11-15T12:00:00.5+00:00');

        return new EndOldAddressAccessHandler(
            $this->accounts,
            new EndMailedLoginsHandler(
                $this->invitations,
                new InMemoryLoginChallengeRepository(),
                $authorization,
                $this->auditTrail,
                $this->transaction,
                $clock,
            ),
            new RevokeMemberApiTokensHandler($this->tokens, $authorization, $this->auditTrail, $this->transaction, $clock),
            $authorization,
            new FixedExecutionContext(new Actor($actorId ?? Uuid::v7(), [Role::Admin])),
            $this->auditTrail,
            $this->transaction,
            $clock,
        );
    }
}
