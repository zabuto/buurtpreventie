<?php

declare(strict_types=1);

namespace App\Tests\Patrol\UseCase\CreateRound;

use App\Patrol\Domain\Catalogue\MeetingPoint;
use App\Patrol\Domain\Catalogue\MeetingPointArchived;
use App\Patrol\Domain\Round\MemberInactive;
use App\Patrol\Domain\Round\RoundComment;
use App\Patrol\Domain\Round\RoundPolicy;
use App\Patrol\Domain\Round\StaffingRule;
use App\Patrol\Domain\Round\WalkerCheck;
use App\Patrol\UseCase\CreateRound\CreateRound;
use App\Patrol\UseCase\CreateRound\CreateRoundHandler;
use App\Settings\UseCase\GetStaffingDefaults\GetStaffingDefaultsHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\Actor;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Channel;
use App\Shared\Domain\MemberProfile;
use App\Shared\Domain\Role;
use App\Tests\Patrol\Fake\InMemoryMeetingPointRepository;
use App\Tests\Patrol\Fake\InMemoryRoundCommentRepository;
use App\Tests\Patrol\Fake\InMemoryRoundRepository;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Shared\Fake\FakeActingMember;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\FixedExecutionContext;
use App\Tests\Shared\Fake\FixedMemberDirectory;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

/**
 * The clock reads 15 November 2026 at 13:00 local time; rounds start on 20 November at 22:00 local time.
 */
final class CreateRoundHandlerTest extends TestCase
{
    private const string NOW = '2026-11-15T12:00:00+00:00';
    private const string STARTS_AT = '2026-11-20T22:00:00+01:00';

    private InMemoryRoundRepository $rounds;
    private InMemoryMeetingPointRepository $meetingPoints;
    private InMemoryRoundCommentRepository $comments;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private FakeActingMember $actingMember;
    private Uuid $jan;
    private Uuid $ria;

    #[Override]
    protected function setUp(): void
    {
        $this->rounds = new InMemoryRoundRepository();
        $this->meetingPoints = new InMemoryMeetingPointRepository();
        $this->comments = new InMemoryRoundCommentRepository();
        $this->transaction = new ImmediateTransaction();
        $this->actingMember = FakeActingMember::keepingTheirRoles();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->jan = Uuid::fromString('0193a3c0-0000-7000-8000-00000000000a');
        $this->ria = Uuid::fromString('0193a3c0-0000-7000-8000-00000000000b');
    }

    #[Test]
    public function it_plans_a_round_with_the_actor_as_first_walker_and_the_default_staffing_rule(): void
    {
        $output = $this->handler()(new CreateRound(self::STARTS_AT));

        $round = $this->rounds->get(Uuid::fromString($output->id));
        $this->assertSame('2026-11-20T21:00:00+00:00', $round->startsAt()->format(\DATE_ATOM));
        $this->assertEquals([$this->jan], $round->walkerIds());
        $this->assertNull($round->participationOf($this->jan)?->onBehalfOf());
        $this->assertEquals(new StaffingRule(minimumWalkers: 2, maximumWalkers: 7), $round->staffingRule());
    }

    #[Test]
    public function it_asks_whether_the_actor_may_create_a_round_for_the_first_walker(): void
    {
        $authorization = FakeAuthorization::granting();

        $this->handler(authorization: $authorization)(new CreateRound(self::STARTS_AT));

        $this->assertEquals([['round.create', $this->jan]], $authorization->asked);
    }

    #[Test]
    public function it_plans_a_round_on_behalf_of_another_member_who_owns_it(): void
    {
        $output = $this->handler(actor: new Actor($this->ria, [Role::Coordinator]))(new CreateRound(self::STARTS_AT, firstWalkerId: $this->jan->toRfc4122()));

        $round = $this->rounds->get(Uuid::fromString($output->id));
        $this->assertEquals([$this->jan, $this->ria], [$round->ownerId(), $round->participationOf($this->jan)?->onBehalfOf()]);
    }

    #[Test]
    public function it_refuses_a_first_walker_who_is_not_active(): void
    {
        $directory = new FixedMemberDirectory([
            FixedMemberDirectory::activeProfile($this->ria),
            new MemberProfile($this->jan, 'Jan B.', 'Jan Bakker', null, active: false),
        ]);

        $refusal = null;
        try {
            $this->handler(actor: new Actor($this->ria, [Role::Coordinator]), directory: $directory)(
                new CreateRound(self::STARTS_AT, firstWalkerId: $this->jan->toRfc4122()),
            );
        } catch (MemberInactive $exception) {
            $refusal = $exception;
        }

        $this->assertEquals(MemberInactive::forMember($this->jan), $refusal);
        $this->assertSame([[], []], [$this->rounds->all(), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_starts_from_a_meeting_point_with_a_note(): void
    {
        $meetingPoint = MeetingPoint::create('Speeltuin');
        $this->meetingPoints->add($meetingPoint);

        $output = $this->handler()(new CreateRound(self::STARTS_AT, meetingPointId: $meetingPoint->id()->toRfc4122(), startNote: 'Bij het hek'));

        $round = $this->rounds->get(Uuid::fromString($output->id));
        $this->assertSame([$meetingPoint, 'Bij het hek'], [$round->meetingPoint(), $round->startNote()]);
    }

    #[Test]
    public function it_refuses_an_archived_meeting_point(): void
    {
        $meetingPoint = MeetingPoint::create('Speeltuin');
        $meetingPoint->archive();
        $this->meetingPoints->add($meetingPoint);

        $this->expectExceptionObject(MeetingPointArchived::forItem($meetingPoint->id()));

        $this->handler()(new CreateRound(self::STARTS_AT, meetingPointId: $meetingPoint->id()->toRfc4122()));
    }

    #[Test]
    public function it_records_who_created_the_round_and_for_whom(): void
    {
        $output = $this->handler(actor: new Actor($this->ria, [Role::Coordinator]))(new CreateRound(self::STARTS_AT, firstWalkerId: $this->jan->toRfc4122()));

        $this->assertEquals(
            [
                new AuditedAction('round.created', 'round', Uuid::fromString($output->id), [
                    'startsAt' => ['old' => null, 'new' => '2026-11-20T21:00:00+00:00'],
                    'firstWalker' => ['old' => null, 'new' => $this->jan->toRfc4122()],
                ]),
            ],
            $this->auditTrail->recorded,
        );
    }

    #[Test]
    public function it_posts_the_comment_of_the_creator_on_the_round(): void
    {
        $context = new FixedExecutionContext(new Actor($this->jan, [Role::Walker]), Channel::Mcp);

        $output = $this->handler(context: $context)(new CreateRound(self::STARTS_AT, comment: 'Wie loopt er mee?'));

        $comments = $this->comments->forRound($this->rounds->get(Uuid::fromString($output->id)));
        $this->assertSame([[$this->jan->toRfc4122(), 'Wie loopt er mee?', Channel::Mcp]], \array_map(
            static fn(RoundComment $comment): array => [$comment->authorId()->toRfc4122(), $comment->text(), $comment->channel()],
            $comments,
        ));
        $this->assertSame(
            ['round.created', 'comment.added'],
            \array_map(static fn(AuditedAction $action): string => $action->action, $this->auditTrail->recorded),
        );
    }

    /**
     * The voter saw the role before the request waited for its lock on the member.
     */
    #[Test]
    public function it_refuses_a_round_when_the_actor_lost_the_role_walker_in_the_meantime(): void
    {
        $directory = new FixedMemberDirectory([FixedMemberDirectory::activeProfile($this->jan)], roles: [Role::Analyst]);

        $refusal = null;
        try {
            $this->handler(directory: $directory)(new CreateRound(self::STARTS_AT));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([[], []], [$this->rounds->all(), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_changes_nothing_when_access_is_denied(): void
    {
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler(authorization: $authorization)(new CreateRound(self::STARTS_AT, comment: 'Wie loopt er mee?'));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertEquals([['round.create', $this->jan]], $authorization->asked);
        $this->assertSame([[], []], [$this->rounds->all(), $this->auditTrail->recorded]);
    }

    #[Test]
    public function it_plans_no_round_for_another_once_the_coordinator_lost_a_role(): void
    {
        $this->actingMember = FakeActingMember::losingARole();
        $coordinator = new Actor(Uuid::v7(), [Role::Coordinator]);

        $refusal = null;
        try {
            $this->handler(actor: $coordinator)(new CreateRound(self::STARTS_AT, firstWalkerId: $this->jan->toRfc4122()));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['participation.sign_up', $this->jan->toRfc4122()]], $this->actingMember->asked);
        $this->assertSame([[], []], [$this->rounds->all(), $this->auditTrail->recorded]);
    }

    /**
     * A round needs someone to credit its comment to; without an actor the first walker would seem to have written it.
     */
    #[Test]
    public function it_refuses_a_round_for_another_member_without_an_actor(): void
    {
        $refusal = null;
        try {
            $this->handler(context: new FixedExecutionContext())(new CreateRound(
                self::STARTS_AT,
                firstWalkerId: $this->jan->toRfc4122(),
                comment: 'Wie loopt er mee?',
            ));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([[], []], [$this->rounds->all(), $this->auditTrail->recorded]);
    }

    private function handler(
        ?Actor $actor = null,
        ?FakeAuthorization $authorization = null,
        ?FixedMemberDirectory $directory = null,
        ?FixedExecutionContext $context = null,
    ): CreateRoundHandler {
        return new CreateRoundHandler(
            $this->rounds,
            $this->meetingPoints,
            $this->comments,
            $authorization ?? FakeAuthorization::granting(),
            $this->auditTrail,
            $this->transaction,
            new MockClock(self::NOW),
            $context ?? new FixedExecutionContext($actor ?? new Actor($this->jan, [Role::Walker])),
            new WalkerCheck(
                $directory ?? new FixedMemberDirectory([
                    FixedMemberDirectory::activeProfile($this->jan),
                    FixedMemberDirectory::activeProfile($this->ria, 'Ria S.'),
                ]),
                new RoundPolicy(),
                $this->actingMember,
            ),
            new GetStaffingDefaultsHandler(new InMemorySettingRepository()),
        );
    }
}
