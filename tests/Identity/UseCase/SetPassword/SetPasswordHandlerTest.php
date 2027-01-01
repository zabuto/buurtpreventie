<?php

declare(strict_types=1);

namespace App\Tests\Identity\UseCase\SetPassword;

use App\Identity\Domain\CodeAttempt;
use App\Identity\Domain\GuessablePasswords;
use App\Identity\Domain\Invitation;
use App\Identity\Domain\LoginChallenge;
use App\Identity\Domain\PasswordTooWeak;
use App\Identity\Infrastructure\Password\SymfonyPasswordStrengthMeter;
use App\Identity\UseCase\SetPassword\SetPassword;
use App\Identity\UseCase\SetPassword\SetPasswordHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\Actor;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\MemberProfile;
use App\Shared\Domain\ReauthenticationRequired;
use App\Tests\Identity\Fake\InMemoryAccountRepository;
use App\Tests\Identity\Fake\InMemoryInvitationRepository;
use App\Tests\Identity\Fake\InMemoryLoginChallengeRepository;
use App\Tests\Identity\Fake\ListedPasswords;
use App\Tests\Identity\Fake\PasswordHashers;
use App\Tests\Identity\Fake\RecordingCurrentSession;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\FixedExecutionContext;
use App\Tests\Shared\Fake\FixedMemberDirectory;
use App\Tests\Shared\Fake\FixedRecentAuthentication;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SensitiveParameter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

final class SetPasswordHandlerTest extends TestCase
{
    private InMemoryAccountRepository $accounts;
    private InMemoryInvitationRepository $invitations;
    private InMemoryLoginChallengeRepository $challenges;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private RecordingCurrentSession $currentSession;
    private Uuid $memberId;

    #[Override]
    protected function setUp(): void
    {
        $this->accounts = new InMemoryAccountRepository();
        $this->invitations = new InMemoryInvitationRepository();
        $this->challenges = new InMemoryLoginChallengeRepository();
        $this->transaction = new ImmediateTransaction();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->currentSession = new RecordingCurrentSession();
        $this->memberId = Uuid::v7();
    }

    #[Test]
    public function it_opens_an_account_with_the_hashed_password(): void
    {
        $this->handler()(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));

        $hash = (string) $this->accounts->ofMember($this->memberId)?->passwordHash();
        $this->assertTrue(PasswordHashers::cheap()->verify($hash, 'een lang voorbeeldwachtwoord'));
        $this->assertStringNotContainsString('voorbeeldwachtwoord', $hash);
    }

    #[Test]
    public function it_sets_a_passphrase_of_unrelated_words(): void
    {
        $this->handler()(new SetPassword('tafel wolk potlood', $this->memberId->toRfc4122()));

        $this->assertTrue(PasswordHashers::cheap()->verify((string) $this->accounts->ofMember($this->memberId)?->passwordHash(), 'tafel wolk potlood'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function guessablePasswords(): iterable
    {
        yield 'on the list of common passwords' => ['Dit wachtwoord is geheim'];
        yield 'with the name of the member' => ['Bakker loopt in de wijk'];
        yield 'with the email address of the member' => ['Wandelaar77 in de buurt'];
        yield 'too simple' => ['aaaaaaaaaaaaaaaa'];
    }

    #[DataProvider('guessablePasswords')]
    #[Test]
    public function it_refuses_a_guessable_password_and_sets_nothing(#[SensitiveParameter] string $password): void
    {
        $refusal = null;
        try {
            $this->handler()(new SetPassword($password, $this->memberId->toRfc4122()));
        } catch (PasswordTooWeak $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(PasswordTooWeak::class, $refusal);
        $this->assertSame([null, [], []], [$this->accounts->ofMember($this->memberId), $this->auditTrail->recorded, $this->currentSession->kept]);
    }

    #[Test]
    public function it_replaces_the_password_of_an_existing_account(): void
    {
        $handler = $this->handler();
        $handler(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));

        $handler(new SetPassword('een ander lang wachtwoord', $this->memberId->toRfc4122()));

        $hash = (string) $this->accounts->ofMember($this->memberId)?->passwordHash();
        $this->assertSame([false, true], [
            PasswordHashers::cheap()->verify($hash, 'een lang voorbeeldwachtwoord'),
            PasswordHashers::cheap()->verify($hash, 'een ander lang wachtwoord'),
        ]);
    }

    /**
     * The moment is signed into every "stay logged in" cookie, so the new password ends them all.
     */
    #[Test]
    public function it_notes_when_the_password_changed(): void
    {
        $this->handler()(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));

        $this->assertEquals(new DateTimeImmutable('2026-11-16T10:00:00+00:00'), $this->accounts->ofMember($this->memberId)?->credentialsChangedAt());
    }

    #[Test]
    public function it_ends_the_open_invitations_of_the_member_and_of_nobody_else(): void
    {
        $now = new DateTimeImmutable('2026-11-16T10:00:00+00:00');
        $own = Invitation::issue($this->memberId, 'bpi_' . \str_repeat('a', 64), $now);
        $ofAnother = Invitation::issue(Uuid::v7(), 'bpi_' . \str_repeat('b', 64), $now);
        $this->invitations->add($own);
        $this->invitations->add($ofAnother);

        $this->handler()(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));

        $this->assertSame([false, true], [$own->isOpenAt($now), $ofAnother->isOpenAt($now)]);
    }

    #[Test]
    public function it_records_the_change_without_the_password(): void
    {
        $this->handler()(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));

        $this->assertEquals([new AuditedAction('account.password_changed', 'member', $this->memberId)], $this->auditTrail->recorded);
    }

    #[Test]
    public function it_sets_nothing_when_access_is_denied(): void
    {
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertEquals([['account.set_password', $this->memberId]], $authorization->asked);
        $this->assertSame([null, []], [$this->accounts->ofMember($this->memberId), $this->auditTrail->recorded]);
    }

    /**
     * A new password ends every session of the member but the one that set it.
     */
    #[Test]
    public function it_keeps_the_session_that_set_the_new_password(): void
    {
        $this->handler()(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));

        $this->assertEquals([$this->memberId], $this->currentSession->kept);
    }

    #[Test]
    public function it_sets_the_password_of_the_member_acting_when_no_member_is_named(): void
    {
        $this->handler()(new SetPassword('een lang voorbeeldwachtwoord'));

        $this->assertTrue(PasswordHashers::cheap()->verify(
            (string) $this->accounts->ofMember($this->memberId)?->passwordHash(),
            'een lang voorbeeldwachtwoord',
        ));
    }

    /**
     * The current password is never asked here: POST /auth/confirm checks it, behind the login throttling, and makes
     * the session recent. After logging in with a code the session is recent, which is how a forgotten password is
     * replaced.
     */
    #[Test]
    public function it_sets_nothing_without_a_recent_login(): void
    {
        $refusal = null;
        try {
            $this->handler(recent: false)(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));
        } catch (ReauthenticationRequired $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(ReauthenticationRequired::class, $refusal);
        $this->assertSame([null, [], []], [$this->accounts->ofMember($this->memberId), $this->auditTrail->recorded, $this->currentSession->kept]);
    }

    /**
     * An erasure removes the account, so a password stored after it would leave an account of nobody.
     */
    #[Test]
    public function it_sets_no_password_for_a_member_who_was_deactivated_or_erased_since_the_request_came_in(): void
    {
        $refusal = null;
        try {
            $this->handler(active: false)(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertNotNull($refusal);
        $this->assertNull($this->accounts->ofMember($this->memberId));
        $this->assertSame([], $this->auditTrail->recorded);
    }

    /**
     * A session that an admin or a new password ended while its request waited for the member would take the account
     * back with a password of its own.
     */
    #[Test]
    public function it_sets_no_password_from_a_session_that_ended_since_the_request_came_in(): void
    {
        $this->currentSession->countsUntilCommit = false;

        $refusal = null;
        try {
            $this->handler()(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertNotNull($refusal);
        $this->assertSame([null, [], []], [$this->accounts->ofMember($this->memberId), $this->auditTrail->recorded, $this->currentSession->kept]);
    }

    #[Test]
    public function it_ends_the_open_login_codes_of_the_member_and_of_nobody_else(): void
    {
        $now = new DateTimeImmutable('2026-11-16T10:00:00+00:00');
        $own = LoginChallenge::open(\str_repeat('a', 32), $this->memberId, 'hash', $now);
        $other = LoginChallenge::open(\str_repeat('b', 32), Uuid::v7(), 'hash', $now);
        $this->challenges->add($own);
        $this->challenges->add($other);

        $this->handler()(new SetPassword('een lang voorbeeldwachtwoord', $this->memberId->toRfc4122()));

        $this->assertSame([CodeAttempt::Wrong, CodeAttempt::Accepted], [$own->attempt('hash', $now), $other->attempt('hash', $now)]);
    }

    private function handler(?FakeAuthorization $authorization = null, bool $recent = true, bool $active = true): SetPasswordHandler
    {
        return new SetPasswordHandler(
            $this->accounts,
            $this->invitations,
            $this->challenges,
            PasswordHashers::cheap(),
            $authorization ?? FakeAuthorization::granting(),
            new FixedExecutionContext(new Actor($this->memberId, [])),
            new FixedRecentAuthentication($recent),
            new FixedMemberDirectory(
                [new MemberProfile($this->memberId, 'Mila J.', 'Mila J. Bakker', null, $active)],
                emails: [$this->memberId->toRfc4122() => 'wandelaar77@example.org'],
            ),
            new GuessablePasswords(new ListedPasswords(['ditwachtwoordisgeheim']), new SymfonyPasswordStrengthMeter()),
            $this->currentSession,
            $this->auditTrail,
            $this->transaction,
            new MockClock('2026-11-16T10:00:00+00:00'),
        );
    }
}
