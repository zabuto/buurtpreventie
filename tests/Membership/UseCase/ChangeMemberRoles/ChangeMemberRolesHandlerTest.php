<?php

declare(strict_types=1);

namespace App\Tests\Membership\UseCase\ChangeMemberRoles;

use App\Membership\Domain\LastAdmin;
use App\Membership\Domain\LastAdminGuard;
use App\Membership\Domain\Member;
use App\Membership\UseCase\ChangeMemberRoles\ChangeMemberRoles;
use App\Membership\UseCase\ChangeMemberRoles\ChangeMemberRolesHandler;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\StaffingRule;
use App\Patrol\UseCase\WithdrawMemberFromUpcomingRounds\WithdrawMemberFromUpcomingRoundsHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\ReauthenticationRequired;
use App\Shared\Domain\Role;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Patrol\Fake\InMemoryRoundRepository;
use App\Tests\Shared\Fake\FakeActingMember;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\FixedRecentAuthentication;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use App\Tests\Shared\Fake\RecordingNotifier;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

final class ChangeMemberRolesHandlerTest extends TestCase
{
    private InMemoryMemberRepository $members;
    private InMemoryRoundRepository $rounds;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private FakeActingMember $actingMember;
    private Member $jan;

    #[Override]
    protected function setUp(): void
    {
        $this->members = new InMemoryMemberRepository();
        $this->rounds = new InMemoryRoundRepository();
        $this->transaction = new ImmediateTransaction();
        $this->actingMember = FakeActingMember::keepingTheirRoles();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->jan = MemberFixture::stored($this->members, 'jan@example.org', 'Jan Bakker', 'Jan B.', [Role::Walker]);
    }

    #[Test]
    public function it_replaces_the_roles(): void
    {
        $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['coordinator', 'admin']));

        $this->assertSame([Role::Coordinator, Role::Admin], $this->jan->roles());
    }

    #[Test]
    public function it_records_the_old_and_new_roles(): void
    {
        $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['walker', 'coordinator']));

        $this->assertEquals(
            [new AuditedAction('member.roles_changed', 'member', $this->jan->id(), [
                'roles' => ['old' => 'walker', 'new' => 'walker,coordinator'],
            ])],
            $this->auditTrail->recorded,
        );
    }

    #[Test]
    public function it_records_nothing_when_the_member_has_exactly_these_roles(): void
    {
        $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['walker', 'analyst']));
        $recorded = $this->auditTrail->recorded;

        $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['analyst', 'walker', 'walker']));

        $this->assertSame($recorded, $this->auditTrail->recorded);
    }

    #[Test]
    public function it_changes_nothing_when_access_is_denied(): void
    {
        $refusal = null;
        try {
            $this->handler(FakeAuthorization::refusing())(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['admin']));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([[Role::Walker], []], [$this->jan->roles(), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_changes_nothing_once_the_acting_member_lost_a_role(): void
    {
        $this->actingMember = FakeActingMember::losingARole();
        $refusal = null;
        try {
            $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['admin']));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['member.change_roles', $this->jan->id()->toRfc4122()]], $this->actingMember->asked);
        $this->assertSame([[Role::Walker], []], [$this->jan->roles(), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_refuses_to_take_the_admin_role_from_the_last_admin(): void
    {
        $this->jan->changeRoles([Role::Admin]);

        $refusal = null;
        try {
            $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['walker']));
        } catch (LastAdmin $exception) {
            $refusal = $exception;
        }

        $this->assertEquals(LastAdmin::forMember($this->jan->id()), $refusal);
        $this->assertSame([[Role::Admin], []], [$this->jan->roles(), $this->auditTrail->recorded]);
    }

    /**
     * A deactivated admin cannot log in, so they manage nothing.
     */
    #[Test]
    public function it_refuses_to_take_the_admin_role_when_the_only_other_admin_is_deactivated(): void
    {
        $this->jan->changeRoles([Role::Admin]);
        $piet = MemberFixture::stored($this->members, 'piet@example.org', 'Piet de Vries', 'Piet V.', [Role::Admin]);
        $piet->deactivate();

        $this->expectException(LastAdmin::class);

        $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['walker']));
    }

    #[Test]
    public function it_takes_the_admin_role_when_another_active_admin_remains(): void
    {
        $this->jan->changeRoles([Role::Admin]);
        MemberFixture::stored($this->members, 'piet@example.org', 'Piet de Vries', 'Piet V.', [Role::Admin]);

        $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['walker']));

        $this->assertSame([Role::Walker], $this->jan->roles());
    }

    #[Test]
    public function it_lets_the_last_admin_keep_the_admin_role_while_other_roles_change(): void
    {
        $this->jan->changeRoles([Role::Admin]);

        $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['admin', 'coordinator']));

        $this->assertSame([Role::Admin, Role::Coordinator], $this->jan->roles());
    }

    /**
     * Without the role the member cannot withdraw, and the others would count on someone who no longer walks.
     */
    #[Test]
    public function it_withdraws_a_member_who_loses_the_walker_role_from_rounds_that_have_not_started(): void
    {
        $upcoming = $this->roundOfJan('2026-11-20T21:00:00+00:00');
        $walked = $this->roundOfJan('2026-11-14T21:00:00+00:00');

        $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['coordinator']));

        $this->assertSame([false, true], [$upcoming->isSignedUp($this->jan->id()), $walked->isSignedUp($this->jan->id())]);
        $this->assertSame(['member.roles_changed', 'participation.withdrawn_automatically'], \array_column($this->auditTrail->recorded, 'action'));
    }

    /**
     * A coordinator can sign up a member without the walker role, so only losing the role ends a sign-up.
     *
     * @param list<Role> $before
     * @param list<string> $after
     */
    #[DataProvider('changesThatKeepTheRounds')]
    #[Test]
    public function it_leaves_the_rounds_alone_when_the_walker_role_is_not_lost(array $before, array $after): void
    {
        $this->jan->changeRoles($before);
        $round = $this->roundOfJan('2026-11-20T21:00:00+00:00');

        $this->handler()(new ChangeMemberRoles($this->jan->id()->toRfc4122(), $after));

        $this->assertTrue($round->isSignedUp($this->jan->id()));
    }

    /**
     * @return iterable<string, array{list<Role>, list<string>}>
     */
    public static function changesThatKeepTheRounds(): iterable
    {
        yield 'the walker role stays' => [[Role::Walker], ['walker', 'coordinator']];
        yield 'the member had no walker role' => [[Role::Analyst], ['coordinator']];
    }

    /**
     * Roles grant rights over every member, so a hijacked session that is not recent cannot hand them out.
     */
    #[Test]
    public function it_refuses_without_a_recent_login(): void
    {
        try {
            $this->handler(recent: false)(new ChangeMemberRoles($this->jan->id()->toRfc4122(), ['coordinator']));
            $this->fail('The roles changed.');
        } catch (ReauthenticationRequired) {
            $this->assertSame([[Role::Walker], []], [$this->jan->roles(), $this->auditTrail->recorded]);
        }
    }

    /**
     * Two others walk along, so the round stays staffed without Jan.
     */
    private function roundOfJan(string $startsAt): Round
    {
        $created = new DateTimeImmutable('2026-11-01T12:00:00+00:00');
        $round = Round::plan(
            new RoundStart(new DateTimeImmutable($startsAt)),
            $this->jan->id(),
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 4),
            $created,
        );
        $round->signUp(Uuid::v7(), $created);
        $round->signUp(Uuid::v7(), $created);
        $this->rounds->add($round);

        return $round;
    }

    private function handler(?FakeAuthorization $authorization = null, bool $recent = true): ChangeMemberRolesHandler
    {
        $authorization ??= FakeAuthorization::granting();

        return new ChangeMemberRolesHandler(
            $authorization,
            $this->auditTrail,
            $this->transaction,
            new LastAdminGuard($this->members),
            new FixedRecentAuthentication($recent),
            new WithdrawMemberFromUpcomingRoundsHandler(
                $this->rounds,
                $authorization,
                $this->auditTrail,
                new RecordingNotifier(),
                $this->transaction,
                new MockClock('2026-11-15T12:00:00+00:00'),
            ),
            $this->actingMember,
        );
    }
}
