<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\GetRound;

use App\Patrol\Domain\Catalogue\MeetingPoint;
use App\Patrol\Domain\Round\ReportReadingPolicy;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundAction;
use App\Patrol\Domain\Round\RoundActions;
use App\Patrol\Domain\Round\RoundComment;
use App\Patrol\Domain\Round\RoundCommentRepository;
use App\Patrol\Domain\Round\RoundPolicy;
use App\Patrol\Domain\Round\RoundReport;
use App\Patrol\Domain\Round\RoundRepository;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\LocalTime;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\MemberProfile;
use App\Shared\Domain\NotFound;
use App\Shared\Domain\ReadAction;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Only Membership knows who is inactive, so inactive walkers show as a count.
 */
#[ReadAction]
final readonly class GetRoundHandler
{
    public function __construct(
        private RoundRepository $rounds,
        private RoundCommentRepository $comments,
        private MemberDirectory $memberDirectory,
        private RoundPolicy $policy,
        private ReportReadingPolicy $readingPolicy,
        private Authorization $authorization,
        private RoundActions $actions,
        private ExecutionContext $executionContext,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws NotFound
     */
    public function __invoke(GetRound $input): GetRoundOutput
    {
        $round = $this->rounds->get(Uuid::fromString($input->roundId));
        $this->authorization->denyUnlessGranted('round.view', $round);

        $now = $this->clock->now();
        $report = $round->report();
        $withNotes = $this->readingPolicy->maySeeNotes($this->executionContext->actor(), $round);
        $comments = $withNotes ? $this->comments->forRound($round) : [];
        $walkers = $this->walkers($round);
        $authors = $this->memberDirectory->profilesOf([
            ...(null === $report ? [] : [$report->authorId()]),
            ...\array_map(static fn(RoundComment $comment): Uuid => $comment->authorId(), $comments),
        ]);

        return new GetRoundOutput(
            id: $round->id()->toRfc4122(),
            startsAt: LocalTime::iso($round->startsAt()),
            daypart: $round->daypart()->value,
            status: $round->status($now)->value,
            walkerCount: $round->walkerCount(),
            minimumWalkers: $round->staffingRule()->minimumWalkers,
            maximumWalkers: $round->staffingRule()->maximumWalkers,
            openSpots: $round->openSpots($now),
            meetingPoint: self::meetingPoint($round->meetingPoint()),
            startNote: $round->startNote(),
            cancelReason: $round->cancellation()->reason(),
            ownerId: $round->ownerId()?->toRfc4122(),
            walkers: $walkers,
            inactiveWalkerCount: $round->walkerCount() - \count($walkers),
            report: null === $report ? null : self::report($report, $authors, $withNotes),
            comments: \array_map(static fn(RoundComment $comment): array => self::comment($comment, $authors), $comments),
            actions: \array_map(
                static fn(RoundAction $action): string => $action->value,
                $this->actions->offeredTo($this->executionContext->actor(), $round, $now),
            ),
        );
    }

    /**
     * @return list<array{id: string, displayName: string|null, name: string|null, phone: string|null}>
     */
    private function walkers(Round $round): array
    {
        $actor = $this->executionContext->actor();
        $withFullNames = $this->policy->maySeeFullNames($actor);
        $withPhones = null !== $actor && $this->policy->maySeeWalkerPhones($actor, $round);

        $walkerIds = $round->walkerIds();
        $profiles = $this->memberDirectory->profilesOf($walkerIds);
        $walkers = [];
        foreach ($walkerIds as $walkerId) {
            $profile = $profiles[$walkerId->toRfc4122()] ?? null;
            if (null === $profile || !$profile->active) {
                continue;
            }

            $walkers[] = self::walker($profile, $withFullNames, $withPhones);
        }

        return $walkers;
    }

    /**
     * Every field is always there, null for what the reader may not see; the profile holds a phone number only with
     * consent.
     *
     * @return array{id: string, displayName: string|null, name: string|null, phone: string|null}
     */
    private static function walker(MemberProfile $profile, bool $withFullName, bool $withPhone): array
    {
        return [
            'id' => $profile->memberId->toRfc4122(),
            'displayName' => $profile->displayName,
            'name' => $withFullName ? $profile->name : null,
            'phone' => $withPhone ? $profile->phone : null,
        ];
    }

    /**
     * @return array{id: string, name: string, latitude: float|null, longitude: float|null}|null
     */
    private static function meetingPoint(?MeetingPoint $meetingPoint): ?array
    {
        if (null === $meetingPoint) {
            return null;
        }

        return [
            'id' => $meetingPoint->id()->toRfc4122(),
            'name' => $meetingPoint->name(),
            'latitude' => $meetingPoint->coordinates()?->latitude,
            'longitude' => $meetingPoint->coordinates()?->longitude,
        ];
    }

    /**
     * @param array<string, MemberProfile> $authors
     *
     * @return array{
     *     id: string,
     *     outcome: string,
     *     outcomeKind: string,
     *     note: string|null,
     *     authorId: string,
     *     authorDisplayName: string|null,
     *     reportedAt: string,
     *     channel: string|null,
     * }
     */
    private static function report(RoundReport $report, array $authors, bool $withNote): array
    {
        return [
            'id' => $report->id()->toRfc4122(),
            'outcome' => $report->outcome()->name(),
            'outcomeKind' => $report->outcome()->kind()->value,
            'note' => $withNote ? $report->note() : null,
            'authorId' => $report->authorId()->toRfc4122(),
            'authorDisplayName' => $authors[$report->authorId()->toRfc4122()]->displayName ?? null,
            'reportedAt' => LocalTime::iso($report->reportedAt()),
            'channel' => $report->channel()?->value,
        ];
    }

    /**
     * @param array<string, MemberProfile> $authors
     *
     * @return array{id: string, authorId: string, authorDisplayName: string|null, text: string, postedAt: string, channel: string|null}
     */
    private static function comment(RoundComment $comment, array $authors): array
    {
        return [
            'id' => $comment->id()->toRfc4122(),
            'authorId' => $comment->authorId()->toRfc4122(),
            'authorDisplayName' => $authors[$comment->authorId()->toRfc4122()]->displayName ?? null,
            'text' => $comment->text(),
            'postedAt' => LocalTime::iso($comment->postedAt()),
            'channel' => $comment->channel()?->value,
        ];
    }
}
