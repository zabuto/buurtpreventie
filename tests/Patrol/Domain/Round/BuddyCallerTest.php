<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Domain\Round;

use App\Patrol\Domain\Round\BuddyCaller;
use App\Patrol\Domain\Round\CalledRound;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\StaffingRule;
use App\Shared\Domain\Notification;
use App\Tests\Shared\Fake\FixedMemberDirectory;
use App\Tests\Shared\Fake\RecordingNotifier;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * The mail goes out at 9:00, 8:00 in UTC. Every round is created on 10 November, so one on 20 November is due five days
 * ahead, on 15 November, and one on 21 November a day later.
 */
final class BuddyCallerTest extends TestCase
{
    private const int NINE = 9;
    private const string DUE = '2026-11-15T08:00:00+00:00';
    private const string BEFORE_DUE = '2026-11-15T07:59:59+00:00';
    private const string NEXT_DAY = '2026-11-16T08:00:00+00:00';

    private RecordingNotifier $notifier;
    private Uuid $jan;
    private Uuid $piet;

    #[Override]
    protected function setUp(): void
    {
        $this->notifier = new RecordingNotifier();
        $this->jan = Uuid::v7();
        $this->piet = Uuid::v7();
    }

    #[Test]
    public function it_mails_each_subscriber_one_list_of_the_rounds_they_do_not_walk(): void
    {
        $ofJan = $this->round('2026-11-20T21:00:00+00:00', $this->jan);
        $ofPiet = $this->round('2026-11-20T21:00:00+00:00', $this->piet);
        $ofOther = $this->round('2026-11-20T21:00:00+00:00');

        $called = $this->caller()->call([$ofJan, $ofPiet, $ofOther], self::NINE, new DateTimeImmutable(self::DUE));

        $this->assertEquals([$this->mail($this->jan, $ofPiet, $ofOther), $this->mail($this->piet, $ofJan, $ofOther)], $this->notifier->sent);
        $this->assertEquals([new CalledRound($ofJan, 1), new CalledRound($ofPiet, 1), new CalledRound($ofOther, 2)], $called);
        $this->assertEquals(new DateTimeImmutable(self::DUE), $ofOther->buddyCallSentAt());
    }

    #[Test]
    public function it_mails_nobody_before_a_call_is_due(): void
    {
        $round = $this->round('2026-11-20T21:00:00+00:00');

        $called = $this->caller()->call([$round], self::NINE, new DateTimeImmutable(self::BEFORE_DUE));

        $this->assertSame([[], [], null], [$called, $this->notifier->sent, $round->buddyCallSentAt()]);
    }

    /**
     * Only the round that is new counts as called; the one of the day before keeps the moment of its own call.
     */
    #[Test]
    public function it_lists_a_round_called_on_an_earlier_day_with_a_new_one(): void
    {
        $earlier = $this->round('2026-11-20T21:00:00+00:00');
        $earlier->markBuddyCallSent(new DateTimeImmutable(self::DUE));
        $new = $this->round('2026-11-21T21:00:00+00:00');

        $called = $this->caller()->call([$earlier, $new], self::NINE, new DateTimeImmutable(self::NEXT_DAY));

        $this->assertEquals([$this->mail($this->jan, $earlier, $new), $this->mail($this->piet, $earlier, $new)], $this->notifier->sent);
        $this->assertEquals([[new CalledRound($new, 2)], new DateTimeImmutable(self::DUE)], [$called, $earlier->buddyCallSentAt()]);
    }

    #[Test]
    public function it_mails_nobody_when_every_open_round_was_called_on_an_earlier_day(): void
    {
        $earlier = $this->round('2026-11-20T21:00:00+00:00');
        $earlier->markBuddyCallSent(new DateTimeImmutable(self::DUE));

        $called = $this->caller()->call([$earlier], self::NINE, new DateTimeImmutable(self::NEXT_DAY));

        $this->assertSame([[], []], [$called, $this->notifier->sent]);
    }

    #[Test]
    public function it_does_not_mail_a_member_who_walks_every_new_round(): void
    {
        $earlier = $this->round('2026-11-20T21:00:00+00:00');
        $earlier->markBuddyCallSent(new DateTimeImmutable(self::DUE));
        $ofJan = $this->round('2026-11-21T21:00:00+00:00', $this->jan);

        $this->caller()->call([$earlier, $ofJan], self::NINE, new DateTimeImmutable(self::NEXT_DAY));

        $this->assertEquals([$this->mail($this->piet, $earlier, $ofJan)], $this->notifier->sent);
    }

    #[Test]
    public function it_leaves_out_a_round_that_found_its_buddy(): void
    {
        $calledAndStaffed = $this->round('2026-11-20T21:00:00+00:00');
        $calledAndStaffed->markBuddyCallSent(new DateTimeImmutable(self::DUE));
        $calledAndStaffed->signUp(Uuid::v7(), new DateTimeImmutable(self::DUE));
        $staffed = $this->round('2026-11-21T21:00:00+00:00');
        $staffed->signUp(Uuid::v7(), new DateTimeImmutable(self::DUE));
        $due = $this->round('2026-11-21T21:00:00+00:00');

        $this->caller()->call([$calledAndStaffed, $staffed, $due], self::NINE, new DateTimeImmutable(self::NEXT_DAY));

        $this->assertEquals([$this->mail($this->jan, $due), $this->mail($this->piet, $due)], $this->notifier->sent);
    }

    /**
     * Otherwise a member who subscribes later would get a call for a round long past its moment.
     */
    #[Test]
    public function it_marks_the_call_as_made_when_nobody_subscribes(): void
    {
        $round = $this->round('2026-11-20T21:00:00+00:00');

        $called = $this->caller([])->call([$round], self::NINE, new DateTimeImmutable(self::DUE));

        $this->assertEquals([[new CalledRound($round, 0)], new DateTimeImmutable(self::DUE)], [$called, $round->buddyCallSentAt()]);
    }

    private function round(string $startsAt, ?Uuid $walker = null): Round
    {
        return Round::plan(
            new RoundStart(new DateTimeImmutable($startsAt)),
            $walker ?? Uuid::v7(),
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            new DateTimeImmutable('2026-11-10T09:00:00+00:00'),
        );
    }

    private function mail(Uuid $recipient, Round ...$rounds): Notification
    {
        return new Notification($recipient, 'round.buddy_needed', [
            'roundIds' => \implode(',', \array_map(static fn(Round $round): string => $round->id()->toRfc4122(), $rounds)),
        ]);
    }

    /**
     * @param list<Uuid>|null $subscribers Jan and Piet unless given
     */
    private function caller(?array $subscribers = null): BuddyCaller
    {
        return new BuddyCaller(
            new FixedMemberDirectory(openRoundSubscribers: $subscribers ?? [$this->jan, $this->piet]),
            $this->notifier,
        );
    }
}
