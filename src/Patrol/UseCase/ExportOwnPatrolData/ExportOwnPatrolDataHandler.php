<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\ExportOwnPatrolData;

use App\Patrol\Domain\Round\BuddyMailings;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundComment;
use App\Patrol\Domain\Round\RoundCommentRepository;
use App\Patrol\Domain\Round\RoundReport;
use App\Patrol\Domain\Round\RoundReportRepository;
use App\Patrol\Domain\Round\RoundRepository;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\LocalTime;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\MemberProfile;
use App\Shared\Domain\ReadAction;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * The rounds the member acting signed up for, the reports and comments they wrote, and the moment of their last buddy
 * mail. Of another member it gives the display name of a buddy and nothing else: the export holds the member's own data.
 */
#[ReadAction]
final readonly class ExportOwnPatrolDataHandler
{
    public function __construct(
        private RoundRepository $rounds,
        private RoundReportRepository $reports,
        private RoundCommentRepository $comments,
        private BuddyMailings $buddyMailings,
        private MemberDirectory $memberDirectory,
        private ExecutionContext $executionContext,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws AccessDenied when nobody acts
     */
    public function __invoke(ExportOwnPatrolData $input): ExportOwnPatrolDataOutput
    {
        $memberId = $this->executionContext->actor()->memberId ?? throw AccessDenied::forAction('patrol.export_own');

        $rounds = $this->rounds->withWalker($memberId);
        $buddyIds = [];
        foreach ($rounds as $round) {
            foreach (self::buddiesOf($round, $memberId) as $buddyId) {
                $buddyIds[$buddyId->toRfc4122()] = $buddyId;
            }
        }
        $profiles = $this->memberDirectory->profilesOf(\array_values($buddyIds));
        $now = $this->clock->now();

        return new ExportOwnPatrolDataOutput(
            \array_map(static fn(Round $round): array => self::round($round, $memberId, $profiles, $now), $rounds),
            \array_map(self::report(...), $this->reports->byAuthor($memberId)),
            \array_map(self::comment(...), $this->comments->byAuthor($memberId)),
            LocalTime::iso($this->buddyMailings->lastSentAt([$memberId])[$memberId->toRfc4122()] ?? null),
        );
    }

    /**
     * @param array<string, MemberProfile> $profiles
     *
     * @return array{roundId: string, startsAt: string, daypart: string, status: string, meetingPoint: string|null, startNote: string|null, joinedAt: string|null, signedUpByCoordinator: bool, buddies: list<string|null>}
     */
    private static function round(Round $round, Uuid $memberId, array $profiles, DateTimeImmutable $now): array
    {
        $participation = $round->participationOf($memberId);
        $buddies = \array_map(
            static fn(Uuid $buddyId): ?string => $profiles[$buddyId->toRfc4122()]->displayName ?? null,
            self::buddiesOf($round, $memberId),
        );

        return [
            'roundId' => $round->id()->toRfc4122(),
            'startsAt' => LocalTime::iso($round->startsAt()),
            'daypart' => $round->daypart()->value,
            'status' => $round->status($now)->value,
            'meetingPoint' => $round->meetingPoint()?->name(),
            'startNote' => $round->startNote(),
            'joinedAt' => LocalTime::iso($participation?->joinedAt()),
            'signedUpByCoordinator' => null !== $participation?->onBehalfOf(),
            'buddies' => $buddies,
        ];
    }

    /**
     * @return array{roundId: string, roundStartsAt: string, outcome: string, note: string|null, reportedAt: string}
     */
    private static function report(RoundReport $report): array
    {
        return [
            'roundId' => $report->round()->id()->toRfc4122(),
            'roundStartsAt' => LocalTime::iso($report->round()->startsAt()),
            'outcome' => $report->outcome()->name(),
            'note' => $report->note(),
            'reportedAt' => LocalTime::iso($report->reportedAt()),
        ];
    }

    /**
     * @return array{roundId: string, text: string, postedAt: string}
     */
    private static function comment(RoundComment $comment): array
    {
        return [
            'roundId' => $comment->round()->id()->toRfc4122(),
            'text' => $comment->text(),
            'postedAt' => LocalTime::iso($comment->postedAt()),
        ];
    }

    /**
     * @return list<Uuid> every walker of the round but the member
     */
    private static function buddiesOf(Round $round, Uuid $memberId): array
    {
        return \array_values(\array_filter($round->walkerIds(), static fn(Uuid $walkerId): bool => !$walkerId->equals($memberId)));
    }
}
