<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\Actor;
use App\Shared\Domain\Authorization;
use DateTimeImmutable;

/**
 * The actions a round offers a member at a moment, so a client shows only buttons that work and holds no rules of its
 * own. The handler of each action checks the same, because the round may change in between.
 */
final readonly class RoundActions
{
    public function __construct(
        private Authorization $authorization,
    ) {
    }

    /**
     * @param Actor|null $actor null for the system, which gets none
     *
     * @return list<RoundAction>
     */
    public function offeredTo(?Actor $actor, Round $round, DateTimeImmutable $now): array
    {
        if (null === $actor) {
            return [];
        }

        $memberId = $actor->memberId;

        return \array_values(\array_filter(
            RoundAction::cases(),
            fn(RoundAction $action): bool => (
                $action->fits($round, $memberId, $now)
                && $this->authorization->isGranted($action->attribute(), $action->subject($round, $memberId))
            ),
        ));
    }
}
