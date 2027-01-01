<?php

declare(strict_types=1);

namespace App\Tests\Membership\UseCase\ChangeMember;

use App\Identity\Domain\Account;
use App\Identity\Domain\Invitation;
use App\Identity\UseCase\EndMailedLogins\EndMailedLoginsHandler;
use App\Identity\UseCase\EndOldAddressAccess\EndOldAddressAccessHandler;
use App\Identity\UseCase\RevokeMemberApiTokens\RevokeMemberApiTokensHandler;
use App\Membership\Domain\DisplayNameTaken;
use App\Membership\Domain\EmailAddressTaken;
use App\Membership\Domain\Member;
use App\Membership\Domain\MemberErased;
use App\Membership\Domain\UniqueMemberDetails;
use App\Membership\UseCase\ChangeMember\ChangeMember;
use App\Membership\UseCase\ChangeMember\ChangeMemberHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\ReauthenticationRequired;
use App\Tests\Identity\Fake\InMemoryAccountRepository;
use App\Tests\Identity\Fake\InMemoryApiTokenRepository;
use App\Tests\Identity\Fake\InMemoryInvitationRepository;
use App\Tests\Identity\Fake\InMemoryLoginChallengeRepository;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Shared\Fake\FakeActingMember;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\FixedExecutionContext;
use App\Tests\Shared\Fake\FixedRecentAuthentication;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class ChangeMemberHandlerTest extends TestCase
{
    private const string NOW = '2026-11-15T12:00:00+00:00';

    private InMemoryMemberRepository $members;
    private InMemoryAccountRepository $accounts;
    private InMemoryInvitationRepository $invitations;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private FakeActingMember $actingMember;
    private Member $jan;

    #[Override]
    protected function setUp(): void
    {
        $this->members = new InMemoryMemberRepository();
        $this->accounts = new InMemoryAccountRepository();
        $this->invitations = new InMemoryInvitationRepository();
        $this->transaction = new ImmediateTransaction();
        $this->actingMember = FakeActingMember::keepingTheirRoles();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->jan = MemberFixture::stored($this->members, 'jan@example.org', 'Jan Bakker', 'Jan B.');
    }

    #[Test]
    public function it_changes_the_details_and_the_certificate(): void
    {
        $this->handler()(new ChangeMember(
            memberId: $this->jan->id()->toRfc4122(),
            email: 'jan.bakker@example.org',
            name: 'Jan Bakker-de Vries',
            displayName: 'Jan BdV',
            phone: '06 8765 4321',
            address: 'Kerkstraat 2',
            certified: true,
        ));

        $this->assertSame(
            ['jan.bakker@example.org', 'Jan Bakker-de Vries', 'Jan BdV', '06 8765 4321', 'Kerkstraat 2', true],
            [
                $this->jan->email()?->value,
                $this->jan->name(),
                $this->jan->displayName(),
                $this->jan->phone()?->value,
                $this->jan->address(),
                $this->jan->isCertified(),
            ],
        );
    }

    #[Test]
    public function it_keeps_the_details_left_out(): void
    {
        $this->handler()(new ChangeMember(memberId: $this->jan->id()->toRfc4122(), displayName: 'Jan Ba.'));

        $this->assertSame(
            ['jan@example.org', 'Jan Bakker', 'Jan Ba.', '06 1234 5678', 'Dorpsstraat 1', false],
            [
                $this->jan->email()?->value,
                $this->jan->name(),
                $this->jan->displayName(),
                $this->jan->phone()?->value,
                $this->jan->address(),
                $this->jan->isCertified(),
            ],
        );
    }

    #[Test]
    public function it_clears_the_phone_number_and_address_given_as_null(): void
    {
        $this->handler()(new ChangeMember(memberId: $this->jan->id()->toRfc4122(), phone: null, address: null));

        $this->assertSame([null, null], [$this->jan->phone(), $this->jan->address()]);
    }

    #[Test]
    public function it_refuses_an_erased_member_even_without_new_details(): void
    {
        $this->jan->erase(new DateTimeImmutable('2026-11-15T12:00:00+00:00'));

        $this->expectException(MemberErased::class);

        $this->handler()(new ChangeMember(memberId: $this->jan->id()->toRfc4122()));
    }

    #[Test]
    public function it_keeps_the_members_own_address_and_display_name_available(): void
    {
        $this->handler()($this->change(email: 'JAN@example.org', displayName: 'jan b'));

        $this->assertSame(['jan@example.org', 'jan b'], [$this->jan->email()?->value, $this->jan->displayName()]);
    }

    #[Test]
    public function it_refuses_an_address_of_another_member_that_differs_only_in_case(): void
    {
        MemberFixture::stored($this->members, 'piet@example.org', 'Piet Jansen', 'Piet J.');

        $this->expectException(EmailAddressTaken::class);

        $this->handler()($this->change(email: 'Piet@Example.org'));
    }

    #[Test]
    public function it_refuses_a_display_name_that_collides_with_another_member(): void
    {
        MemberFixture::stored($this->members, 'jan.h@example.org', 'Jan Hendriks', 'Jan H.');

        $this->expectException(DisplayNameTaken::class);

        $this->handler()($this->change(displayName: 'jan h'));
    }

    #[Test]
    public function it_records_which_details_changed_without_contact_values(): void
    {
        $this->handler()($this->change(displayName: 'Jan Ba.', phone: '06 8765 4321'));

        $this->assertEquals(
            [new AuditedAction('member.changed', 'member', $this->jan->id(), [
                'displayName' => ['old' => 'Jan B.', 'new' => 'Jan Ba.'],
                'phone' => ['old' => null, 'new' => null],
            ])],
            $this->auditTrail->recorded,
        );
    }

    /**
     * The admin picks a member who may use MCP with every role, whichever roles the association allows there.
     */
    #[Test]
    public function it_lets_the_member_use_mcp_and_records_the_old_and_new_value(): void
    {
        $this->handler()(new ChangeMember(memberId: $this->jan->id()->toRfc4122(), mcpAllowed: true));

        $this->assertTrue($this->jan->isMcpAllowed());
        $this->assertEquals(
            [new AuditedAction('member.changed', 'member', $this->jan->id(), ['mcpAllowed' => ['old' => false, 'new' => true]])],
            $this->auditTrail->recorded,
        );
    }

    /**
     * The mailbox of the old address may be someone else's, such as after a typing error.
     */
    #[Test]
    public function it_ends_the_invitation_mailed_to_the_old_address(): void
    {
        $invitation = $this->invited();

        $this->handler()($this->change(email: 'jan.bakker@example.org'));

        $this->assertFalse($invitation->isOpenAt(new DateTimeImmutable(self::NOW)));
        $this->assertEquals(
            [
                new AuditedAction('member.changed', 'member', $this->jan->id(), ['email' => ['old' => null, 'new' => null]]),
                new AuditedAction('account.mailed_logins_ended', 'member', $this->jan->id()),
                new AuditedAction('account.old_address_access_ended', 'member', $this->jan->id()),
            ],
            $this->auditTrail->recorded,
        );
    }

    #[Test]
    public function it_removes_the_password_set_from_the_old_address(): void
    {
        $account = $this->withPassword();

        $this->handler()($this->change(email: 'jan.bakker@example.org'));

        $this->assertNull($account->passwordHash());
    }

    #[Test]
    public function it_leaves_the_invitation_and_the_password_when_the_address_stays(): void
    {
        $invitation = $this->invited();
        $account = $this->withPassword();

        $this->handler()($this->change(displayName: 'Jan Ba.'));

        $this->assertSame([true, 'hash'], [$invitation->isOpenAt(new DateTimeImmutable(self::NOW)), $account->passwordHash()]);
    }

    /**
     * A login code goes to this address, so whoever changes it can log in as the member.
     */
    #[Test]
    public function it_refuses_another_address_without_a_recent_login(): void
    {
        $refusal = null;
        try {
            $this->handler(recent: false)($this->change(email: 'jan.bakker@example.org', displayName: 'Jan Ba.'));
        } catch (ReauthenticationRequired $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(ReauthenticationRequired::class, $refusal);
        $this->assertSame(
            ['jan@example.org', 'Jan B.', []],
            [$this->jan->email()?->value, $this->jan->displayName(), $this->auditTrail->recorded],
        );
    }

    #[Test]
    public function it_changes_the_other_details_without_a_recent_login(): void
    {
        $this->handler(recent: false)($this->change(email: 'JAN@example.org', displayName: 'Jan Ba.'));

        $this->assertSame('Jan Ba.', $this->jan->displayName());
    }

    #[Test]
    public function it_records_nothing_when_nothing_changed(): void
    {
        $this->handler()($this->change());

        $this->assertSame([], $this->auditTrail->recorded);
    }

    #[Test]
    public function it_changes_nothing_when_access_is_denied(): void
    {
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)($this->change(displayName: 'Jan Ba.'));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['member.change', $this->jan]], $authorization->asked);
        $this->assertSame(['Jan B.', []], [$this->jan->displayName(), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_changes_nothing_once_the_acting_member_lost_a_role(): void
    {
        $this->actingMember = FakeActingMember::losingARole();

        $refusal = null;
        try {
            $this->handler()($this->change(displayName: 'Jan Ba.'));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['member.change', $this->jan->id()->toRfc4122()]], $this->actingMember->asked);
        $this->assertSame(['Jan B.', []], [$this->jan->displayName(), $this->auditTrail->recorded]);
    }

    private function change(string $email = 'jan@example.org', string $displayName = 'Jan B.', string $phone = '06 1234 5678'): ChangeMember
    {
        return new ChangeMember(
            memberId: $this->jan->id()->toRfc4122(),
            email: $email,
            name: 'Jan Bakker',
            displayName: $displayName,
            phone: $phone,
            address: 'Dorpsstraat 1',
            certified: false,
        );
    }

    private function invited(): Invitation
    {
        $invitation = Invitation::issue($this->jan->id(), 'bpi_' . \str_repeat('a', 64), new DateTimeImmutable('2026-11-15T10:00:00+00:00'));
        $this->invitations->add($invitation);

        return $invitation;
    }

    private function withPassword(): Account
    {
        $account = Account::open($this->jan->id());
        $account->changePassword('hash', new DateTimeImmutable('2026-11-15T10:00:00+00:00'));
        $this->accounts->add($account);

        return $account;
    }

    private function handler(?FakeAuthorization $authorization = null, bool $recent = true): ChangeMemberHandler
    {
        $authorization ??= FakeAuthorization::granting();
        $clock = new MockClock(self::NOW);

        return new ChangeMemberHandler(
            $this->members,
            new UniqueMemberDetails($this->members),
            $authorization,
            $this->auditTrail,
            $this->transaction,
            new EndOldAddressAccessHandler(
                $this->accounts,
                new EndMailedLoginsHandler(
                    $this->invitations,
                    new InMemoryLoginChallengeRepository(),
                    $authorization,
                    $this->auditTrail,
                    $this->transaction,
                    $clock,
                ),
                new RevokeMemberApiTokensHandler(new InMemoryApiTokenRepository(), $authorization, $this->auditTrail, $this->transaction, $clock),
                $authorization,
                new FixedExecutionContext(),
                $this->auditTrail,
                $this->transaction,
                $clock,
            ),
            new FixedRecentAuthentication($recent),
            $this->actingMember,
        );
    }
}
