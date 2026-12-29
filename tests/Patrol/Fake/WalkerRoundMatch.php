<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Fake;

use App\Patrol\Domain\Round\ListingPeriod;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundStatus;
use App\Patrol\Domain\Round\WalkerRoundQuery;
use App\Patrol\Domain\Round\WalkerRoundView;

/**
 * The rounds of a walker in memory, as DoctrineRoundRepository has them in its query.
 */
final readonly class WalkerRoundMatch
{
    public function __construct(
        private WalkerRoundQuery $query,
    ) {
    }

    public function __invoke(Round $round): bool
    {
        return $round->isSignedUp($this->query->memberId) && self::isWithin($this->query->period, $round) && $this->isInView($round);
    }

    private static function isWithin(?ListingPeriod $period, Round $round): bool
    {
        return null === $period || $round->startsAt() >= $period->from && $round->startsAt() < $period->to;
    }

    private function isInView(Round $round): bool
    {
        return match ($this->query->view) {
            WalkerRoundView::Upcoming => !$round->hasStarted($this->query->now),
            WalkerRoundView::ToReport => RoundStatus::Walked === $round->status($this->query->now) && null === $round->report(),
            WalkerRoundView::All => true,
        };
    }
}
