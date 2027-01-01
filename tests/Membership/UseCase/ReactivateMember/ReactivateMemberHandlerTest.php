<?php

declare(strict_types=1);

namespace App\Tests\Membership\UseCase\ReactivateMember;

use App\Membership\Domain\Member;
use App\Membership\UseCase\ReactivateMember\ReactivateMember;
use App\Membership\UseCase\ReactivateMember\ReactivateMemberHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\ReauthenticationRequired;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Shared\Fake\FakeActingMember;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\FixedRecentAuthentication;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ReactivateMemberHandlerTest extends TestCase
{
    private InMemoryMemberRepository $members;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private FakeActingMember $actingMember;
    private Member $jan;

    #[Override]
    protected function setUp(): void
    {
        $this->members = new InMemoryMemberRepository();
        $this->transaction = new ImmediateTransaction();
        $this->actingMember = FakeActingMember::keepingTheirRoles();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->jan = MemberFixture::stored($this->members, 'jan@example.org', 'Jan Bakker', 'Jan B.');
        $this->jan->deactivate();
    }

    #[Test]
    public function it_reactivates_the_member(): void
    {
        $this->handler()(new ReactivateMember($this->jan->id()->toRfc4122()));

        $this->assertTrue($this->jan->isActive());
    }

    #[Test]
    public function it_records_that_the_member_was_reactivated(): void
    {
        $this->handler()(new ReactivateMember($this->jan->id()->toRfc4122()));

        $this->assertEquals([new AuditedAction('member.reactivated', 'member', $this->jan->id())], $this->auditTrail->recorded);
    }

    #[Test]
    public function it_changes_nothing_when_access_is_denied(): void
    {
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)(new ReactivateMember($this->jan->id()->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['member.reactivate', $this->jan]], $authorization->asked);
        $this->assertSame([false, []], [$this->jan->isActive(), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_changes_nothing_once_the_acting_member_lost_a_role(): void
    {
        $this->actingMember = FakeActingMember::losingARole();

        $refusal = null;
        try {
            $this->handler()(new ReactivateMember($this->jan->id()->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['member.reactivate', $this->jan->id()->toRfc4122()]], $this->actingMember->asked);
        $this->assertSame([false, []], [$this->jan->isActive(), $this->auditTrail->recorded]);
    }

    /**
     * The roles come back with the member, and giving one needs a recent login.
     */
    #[Test]
    public function it_refuses_a_member_with_a_role_without_a_recent_login(): void
    {
        $refusal = null;
        try {
            $this->handler(recent: false)(new ReactivateMember($this->jan->id()->toRfc4122()));
        } catch (ReauthenticationRequired $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(ReauthenticationRequired::class, $refusal);
        $this->assertSame([false, []], [$this->jan->isActive(), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_reactivates_a_member_without_a_role_without_a_recent_login(): void
    {
        $this->jan->changeRoles([]);

        $this->handler(recent: false)(new ReactivateMember($this->jan->id()->toRfc4122()));

        $this->assertTrue($this->jan->isActive());
    }

    #[Test]
    public function it_records_nothing_for_a_member_who_is_active(): void
    {
        $this->jan->reactivate();

        $this->handler()(new ReactivateMember($this->jan->id()->toRfc4122()));

        $this->assertSame([true, []], [$this->jan->isActive(), $this->auditTrail->recorded]);
    }

    private function handler(?FakeAuthorization $authorization = null, bool $recent = true): ReactivateMemberHandler
    {
        return new ReactivateMemberHandler(
            $this->members,
            $authorization ?? FakeAuthorization::granting(),
            $this->auditTrail,
            $this->transaction,
            new FixedRecentAuthentication($recent),
            $this->actingMember,
        );
    }
}
