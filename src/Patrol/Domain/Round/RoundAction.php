<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

/**
 * What a member can do with a round, in the order a client gets them. Signing up and withdrawing are for the member
 * themselves.
 */
enum RoundAction: string
{
    case SignUp = 'sign_up';
    case Withdraw = 'withdraw';
    case Change = 'change';
    case Delete = 'delete';
    case Cancel = 'cancel';
    case Report = 'report';
    case Comment = 'comment';

    /**
     * Whether the state of the round leaves the action open: it would change something and the round would not refuse
     * it. Whether the member may do it is for the voters.
     */
    public function fits(Round $round, Uuid $memberId, DateTimeImmutable $now): bool
    {
        return match ($this) {
            self::SignUp => $round->openSpots($now) > 0 && !$round->isSignedUp($memberId),
            self::Withdraw => !$round->hasStarted($now) && $round->isSignedUp($memberId),
            self::Change, self::Delete => !$round->hasStarted($now),
            self::Cancel => $round->hasStarted($now) && !$round->cancellation()->isCancelled() && null === $round->report(),
            self::Report => RoundStatus::Walked === $round->status($now) && null === $round->report(),
            self::Comment => true,
        };
    }

    /**
     * The voter attribute the handler of the action asks for.
     */
    public function attribute(): string
    {
        return match ($this) {
            self::SignUp => 'participation.sign_up',
            self::Withdraw => 'participation.withdraw',
            self::Change => 'round.change',
            self::Delete => 'round.delete',
            self::Cancel => 'round.cancel',
            self::Report => 'report.submit',
            self::Comment => 'comment.add',
        };
    }

    /**
     * What that voter decides about: who walks, or the round.
     */
    public function subject(Round $round, Uuid $memberId): object
    {
        return match ($this) {
            self::SignUp, self::Withdraw => $memberId,
            default => $round,
        };
    }
}
