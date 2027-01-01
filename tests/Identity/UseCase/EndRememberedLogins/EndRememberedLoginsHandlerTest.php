<?php

declare(strict_types=1);

namespace App\Tests\Identity\UseCase\EndRememberedLogins;

use App\Identity\Domain\Account;
use App\Identity\UseCase\EndRememberedLogins\EndRememberedLogins;
use App\Identity\UseCase\EndRememberedLogins\EndRememberedLoginsHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Tests\Identity\Fake\InMemoryAccountRepository;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

final class EndRememberedLoginsHandlerTest extends TestCase
{
    private const string PASSWORD_SET_AT = '2026-11-01T12:00:00+00:00';

    private InMemoryAccountRepository $accounts;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;

    #[Override]
    protected function setUp(): void
    {
        $this->accounts = new InMemoryAccountRepository();
        $this->transaction = new ImmediateTransaction();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
    }

    #[Test]
    public function it_ends_the_remembered_logins_of_the_member_and_no_other(): void
    {
        $account = $this->account();
        $other = $this->account();

        $this->handler()(new EndRememberedLogins($account->memberId()->toRfc4122()));

        $this->assertEquals(
            [new DateTimeImmutable('2026-11-15T12:00:00+00:00'), new DateTimeImmutable(self::PASSWORD_SET_AT)],
            [$account->credentialsChangedAt(), $other->credentialsChangedAt()],
        );
        $this->assertEquals(
            [new AuditedAction('account.remembered_logins_ended', 'member', $account->memberId())],
            $this->auditTrail->recorded,
        );
    }

    /**
     * The account holds the new version, so a first login that started before it ends as well.
     */
    #[Test]
    public function it_records_the_end_of_a_first_login_in_progress_of_a_member_who_never_logged_in(): void
    {
        $memberId = Uuid::v7();

        $this->handler()(new EndRememberedLogins($memberId->toRfc4122()));

        $this->assertEquals(new DateTimeImmutable('2026-11-15T12:00:00+00:00'), $this->accounts->ofMember($memberId)?->credentialsChangedAt());
        $this->assertEquals([new AuditedAction('account.remembered_logins_ended', 'member', $memberId)], $this->auditTrail->recorded);
    }

    #[Test]
    public function it_ends_nothing_when_access_is_denied(): void
    {
        $account = $this->account();
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)(new EndRememberedLogins($account->memberId()->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertEquals([['account.end_remembered_logins', $account->memberId()]], $authorization->asked);
        $this->assertEquals(new DateTimeImmutable(self::PASSWORD_SET_AT), $account->credentialsChangedAt());
    }

    private function account(): Account
    {
        $account = Account::open(Uuid::v7());
        $account->changePassword('hash', new DateTimeImmutable(self::PASSWORD_SET_AT));
        $this->accounts->add($account);

        return $account;
    }

    private function handler(?FakeAuthorization $authorization = null): EndRememberedLoginsHandler
    {
        return new EndRememberedLoginsHandler(
            $this->accounts,
            $authorization ?? FakeAuthorization::granting(),
            $this->auditTrail,
            $this->transaction,
            new MockClock('2026-11-15T12:00:00.5+00:00'),
        );
    }
}
