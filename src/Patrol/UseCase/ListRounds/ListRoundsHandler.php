<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\ListRounds;

use App\Patrol\Domain\Round\InvalidPeriod;
use App\Patrol\Domain\Round\ListingPeriod;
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
 * Lists the rounds that start in a period, by start, optionally with one status only, each with who
 * walks it and whether the member asking does.
 */
#[ReadAction]
final readonly class ListRoundsHandler
{
    public function __construct(
        private RoundRepository $rounds,
        private WalkerNames $walkerNames,
        private Authorization $authorization,
        private ExecutionContext $executionContext,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws InvalidPeriod for a period that does not end after its start or lasts longer than the maximum
     */
    public function __invoke(ListRounds $input): ListRoundsOutput
    {
        $this->authorization->denyUnlessGranted('round.list');

        $period = new ListingPeriod(new DateTimeImmutable($input->from), new DateTimeImmutable($input->to));

        $now = $this->clock->now();
        $status = null === $input->status ? null : RoundStatus::from($input->status);
        $rounds = \array_values(\array_filter(
            $this->rounds->between($period->from, $period->to),
            static fn(Round $round): bool => null === $status || $round->status($now) === $status,
        ));

        $memberId = $this->executionContext->actor()?->memberId;

        $walkers = $this->walkerNames->perRound($rounds);

        return new ListRoundsOutput(\array_map(
            static fn(Round $round): array => self::summary($round, $now, $memberId, $walkers[$round->id()->toRfc4122()] ?? []),
            $rounds,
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
     *     openSpots: int,
     *     meetingPoint: string|null,
     *     signedUp: bool,
     *     outcomeKind: string|null,
     *     walkers: list<string>,
     * }
     */
    private static function summary(Round $round, DateTimeImmutable $now, ?Uuid $memberId, array $walkers): array
    {
        return [
            'id' => $round->id()->toRfc4122(),
            'startsAt' => LocalTime::iso($round->startsAt()),
            'daypart' => $round->daypart()->value,
            'status' => $round->status($now)->value,
            'walkerCount' => $round->walkerCount(),
            'minimumWalkers' => $round->staffingRule()->minimumWalkers,
            'maximumWalkers' => $round->staffingRule()->maximumWalkers,
            'openSpots' => $round->openSpots($now),
            'meetingPoint' => $round->meetingPoint()?->name(),
            'signedUp' => null !== $memberId && $round->isSignedUp($memberId),
            'outcomeKind' => $round->report()?->outcome()->kind()->value,
            'walkers' => $walkers,
        ];
    }
}
