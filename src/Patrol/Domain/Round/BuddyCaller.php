<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\Notification;
use App\Shared\Domain\Notifier;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

/**
 * Mails the active walkers who want it which rounds seek a buddy: one mail with every such round they do not walk, at
 * most once per local calendar day. A mail goes out only when it holds a round new to the member: one whose call is
 * due, or one called after their mail of an earlier day.
 */
final readonly class BuddyCaller
{
    public function __construct(
        private MemberDirectory $members,
        private Notifier $notifier,
        private BuddyMailings $mailings,
    ) {
    }

    /**
     * @param list<Round> $rounds
     *
     * @return list<CalledRound> the rounds whose call was made, and those a member read of for the first time
     */
    public function call(array $rounds, DateTimeImmutable $now): array
    {
        $calls = OpenCalls::among($rounds, $now);
        if ([] === $calls->rounds) {
            return [];
        }

        $recipients = $this->mail($calls, $now);
        foreach ($calls->due as $round) {
            $round->markBuddyCallSent($now);
            $recipients[$round->id()->toRfc4122()] ??= 0;
        }

        $called = [];
        foreach ($calls->rounds as $round) {
            $count = $recipients[$round->id()->toRfc4122()] ?? null;
            if (null !== $count) {
                $called[] = new CalledRound($round, $count);
            }
        }

        return $called;
    }

    /**
     * @return array<string, int> the number of members a round was new to, by its id
     */
    private function mail(OpenCalls $calls, DateTimeImmutable $now): array
    {
        $subscribers = $this->members->openRoundSubscribers();
        \usort($subscribers, static fn(Uuid $a, Uuid $b): int => \strcmp($a->toRfc4122(), $b->toRfc4122()));
        $lastSentAt = $this->mailings->lastSentAt($subscribers);

        $recipients = [];
        foreach ($subscribers as $memberId) {
            $new = $calls->newTo($memberId, $lastSentAt[$memberId->toRfc4122()] ?? null);
            if ([] === $new || !$this->mailings->claim($memberId, $now)) {
                continue;
            }

            $this->notifier->send(new Notification($memberId, 'round.buddy_needed', ['roundIds' => RoundIdList::of($calls->toJoinFor($memberId))]));
            foreach ($new as $round) {
                $id = $round->id()->toRfc4122();
                $recipients[$id] = ($recipients[$id] ?? 0) + 1;
            }
        }

        return $recipients;
    }
}
