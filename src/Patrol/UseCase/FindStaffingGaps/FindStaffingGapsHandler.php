<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\FindStaffingGaps;

use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundRepository;
use App\Patrol\Domain\Round\RoundStatus;
use App\Patrol\Domain\Round\WalkerNames;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\LocalTime;
use App\Shared\Domain\ReadAction;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Each gap says whether the member asking walks the round, so a client tells their own rounds from the ones to join.
 * A full round is never a gap: its maximum is never below its minimum.
 */
#[ReadAction]
final readonly class FindStaffingGapsHandler
{
    public function __construct(
        private RoundRepository $rounds,
        private WalkerNames $walkerNames,
        private Authorization $authorization,
        private ExecutionContext $executionContext,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(FindStaffingGaps $input): FindStaffingGapsOutput
    {
        $this->authorization->denyUnlessGranted('round.list');

        $now = $this->clock->now();
        $until = null === $input->days ? null : $now->modify(\sprintf('+%d days', $input->days));
        $gaps = \array_values(\array_filter(
            $this->rounds->upcoming($now),
            static fn(Round $round): bool => (
                RoundStatus::SeekingBuddy === $round->status($now)
                && (null === $until || $round->startsAt() < $until)
            ),
        ));

        $memberId = $this->executionContext->actor()?->memberId;
        $walkers = $this->walkerNames->perRound($gaps);

        return new FindStaffingGapsOutput(\array_map(
            static fn(Round $round): array => self::gap($round, $now, $memberId, $walkers[$round->id()->toRfc4122()] ?? []),
            $gaps,
        ));
    }

    /**
     * @param list<string> $walkers
     *
     * @return array{
     *     id: string,
     *     startsAt: string,
     *     daypart: string,
     *     status: string,
     *     walkerCount: int,
     *     minimumWalkers: int,
     *     maximumWalkers: int,
     *     walkersNeeded: int,
     *     openSpots: int,
     *     meetingPoint: string|null,
     *     signedUp: bool,
     *     walkers: list<string>,
     * }
     */
    private static function gap(Round $round, DateTimeImmutable $now, ?Uuid $memberId, array $walkers): array
    {
        $minimum = $round->staffingRule()->minimumWalkers;

        return [
            'id' => $round->id()->toRfc4122(),
            'startsAt' => LocalTime::iso($round->startsAt()),
            'daypart' => $round->daypart()->value,
            'status' => $round->status($now)->value,
            'walkerCount' => $round->walkerCount(),
            'minimumWalkers' => $minimum,
            'maximumWalkers' => $round->staffingRule()->maximumWalkers,
            'walkersNeeded' => $minimum - $round->walkerCount(),
            'openSpots' => $round->openSpots($now),
            'meetingPoint' => $round->meetingPoint()?->name(),
            'signedUp' => null !== $memberId && $round->isSignedUp($memberId),
            'walkers' => $walkers,
        ];
    }
}
