<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Domain\Round;

use App\Patrol\Domain\Round\BuddyCaller;
use App\Patrol\Domain\Round\CalledRound;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\StaffingRule;
use App\Shared\Domain\Notification;
use App\Tests\Patrol\Fake\InMemoryBuddyMailings;
use App\Tests\Shared\Fake\FixedMemberDirectory;
use App\Tests\Shared\Fake\RecordingNotifier;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Every round is created on 10 November, so the call of a round on 20 November at 21:00 in UTC, 22:00 local time, is
 * due five days ahead: 15 November at 21:00.
 */
final class BuddyCallerTest extends TestCase
{
    private const string DUE = '2026-11-15T21:00:00+00:00';
    private const string BEFORE_DUE = '2026-11-15T20:59:59+00:00';
    private const string NEXT_DAY = '2026-11-16T08:00:00+00:00';

    private InMemoryBuddyMailings $mailings;
    private RecordingNotifier $notifier;
    private Uuid $jan;
    private Uuid $piet;

    #[Override]
    protected function setUp(): void
    {
        $this->mailings = new InMemoryBuddyMailings();
        $this->notifier = new RecordingNotifier();
        $this->jan = Uuid::fromString('0193a3c0-0000-7000-8000-00000000000a');
        $this->piet = Uuid::fromString('0193a3c0-0000-7000-8000-00000000000b');
    }

    #[Test]
    public function it_mails_each_subscriber_one_list_of_the_rounds_they_do_not_walk(): void
    {
        $ofJan = $this->round('2026-11-20T21:00:00+00:00', $this->jan);
        $ofPiet = $this->round('2026-11-20T21:00:00+00:00', $this->piet);
        $ofOther = $this->round('2026-11-20T21:00:00+00:00');

        $called = $this->caller()->call([$ofJan, $ofPiet, $ofOther], new DateTimeImmutable(self::DUE));

        $this->assertEquals([$this->mail($this->jan, $ofPiet, $ofOther), $this->mail($this->piet, $ofJan, $ofOther)], $this->notifier->sent);
        $this->assertEquals([new CalledRound($ofJan, 1), new CalledRound($ofPiet, 1), new CalledRound($ofOther, 2)], $called);
        $this->assertEquals(new DateTimeImmutable(self::DUE), $ofOther->buddyCallSentAt());
    }

    #[Test]
    public function it_mails_nobody_before_a_call_is_due(): void
    {
        $round = $this->round('2026-11-20T21:00:00+00:00');

        $called = $this->caller()->call([$round], new DateTimeImmutable(self::BEFORE_DUE));

        $this->assertSame([[], [], null], [$called, $this->notifier->sent, $round->buddyCallSentAt()]);
    }

    /**
     * Otherwise the later call of the day would find that everyone had their mail.
     */
    #[Test]
    public function it_takes_along_a_round_whose_call_is_due_later_that_day_but_not_the_day_after(): void
    {
        $due = $this->round('2026-11-20T21:00:00+00:00');
        $laterThatDay = $this->round('2026-11-20T22:30:00+00:00');
        $dayAfter = $this->round('2026-11-20T23:00:00+00:00');

        $this->caller()->call([$due, $laterThatDay, $dayAfter], new DateTimeImmutable(self::DUE));

        $this->assertEquals([$this->mail($this->jan, $due, $laterThatDay), $this->mail($this->piet, $due, $laterThatDay)], $this->notifier->sent);
        $this->assertNull($dayAfter->buddyCallSentAt());
    }

    #[Test]
    public function it_lists_a_round_called_on_an_earlier_day_that_seeks_a_buddy(): void
    {
        $earlier = $this->round('2026-11-20T21:00:00+00:00');
        $this->caller()->call([$earlier], new DateTimeImmutable(self::DUE));
        $due = $this->round('2026-11-21T21:00:00+00:00');

        $called = $this->caller()->call([$earlier, $due], new DateTimeImmutable('2026-11-16T21:00:00+00:00'));

        $this->assertEquals([$this->mail($this->jan, $earlier, $due), $this->mail($this->piet, $earlier, $due)], \array_slice($this->notifier->sent, 2));
        $this->assertEquals([new CalledRound($due, 2)], $called);
    }

    #[Test]
    public function it_mails_nothing_when_a_member_read_of_every_round_on_an_earlier_day(): void
    {
        $round = $this->round('2026-11-20T21:00:00+00:00');
        $this->caller()->call([$round], new DateTimeImmutable(self::DUE));

        $called = $this->caller()->call([$round], new DateTimeImmutable(self::NEXT_DAY));

        $this->assertSame([[], 2], [$called, \count($this->notifier->sent)]);
    }

    /**
     * The second round is planned an hour after the mail and starts the next day; the member reads of it that day.
     */
    #[Test]
    public function it_keeps_a_round_called_after_the_mail_of_the_day_for_the_next_day(): void
    {
        $first = $this->round('2026-11-20T21:00:00+00:00');
        $caller = $this->caller();
        $caller->call([$first], new DateTimeImmutable(self::DUE));
        $late = $this->round('2026-11-16T20:00:00+00:00', createdAt: '2026-11-15T22:00:00+00:00');

        $sameDay = $caller->call([$first, $late], new DateTimeImmutable('2026-11-15T22:00:00+00:00'));
        $sentThatDay = \count($this->notifier->sent);
        $nextDay = $caller->call([$late, $first], new DateTimeImmutable(self::NEXT_DAY));

        $this->assertEquals([[new CalledRound($late, 0)], 2], [$sameDay, $sentThatDay]);
        $this->assertEquals([new CalledRound($late, 2)], $nextDay);
        $this->assertEquals([$this->mail($this->jan, $late, $first), $this->mail($this->piet, $late, $first)], \array_slice($this->notifier->sent, 2));
    }

    /**
     * At 08:59 local time nothing goes out, at 09:00 it does: a mail for a call of the day before wakes nobody.
     */
    #[Test]
    public function it_waits_until_nine_in_the_morning_with_a_round_called_after_the_mail_of_the_day_before(): void
    {
        $caller = $this->caller();
        $late = $this->missedOnTheDayOfTheMail($caller);

        $caller->call([$late], new DateTimeImmutable('2026-11-16T07:59:59+00:00'));
        $sentBeforeNine = \count($this->notifier->sent);
        $caller->call([$late], new DateTimeImmutable('2026-11-16T08:00:00+00:00'));

        $this->assertSame([2, 4], [$sentBeforeNine, \count($this->notifier->sent)]);
    }

    /**
     * The member gets no second mail that day, so a call due that evening would reach them a day late.
     */
    #[Test]
    public function it_takes_the_calls_of_the_day_along_with_a_round_called_after_the_mail_of_the_day_before(): void
    {
        $caller = $this->caller();
        $late = $this->missedOnTheDayOfTheMail($caller);
        $dueTonight = $this->round('2026-11-21T18:00:00+00:00');

        $called = $caller->call([$late, $dueTonight], new DateTimeImmutable(self::NEXT_DAY));

        $this->assertEquals(
            [$this->mail($this->jan, $late, $dueTonight), $this->mail($this->piet, $late, $dueTonight)],
            \array_slice($this->notifier->sent, 2),
        );
        $this->assertEquals([new CalledRound($late, 2), new CalledRound($dueTonight, 2)], $called);
    }

    /**
     * Everyone had their mail, so the calls of that evening keep their own moment.
     */
    #[Test]
    public function it_leaves_a_round_called_after_the_mail_alone_for_the_rest_of_that_day(): void
    {
        $caller = $this->caller();
        $caller->call([$this->round('2026-11-20T09:00:00+00:00')], new DateTimeImmutable('2026-11-15T09:00:00+00:00'));
        $late = $this->round('2026-11-16T08:00:00+00:00', createdAt: '2026-11-15T10:00:00+00:00');
        $caller->call([$late], new DateTimeImmutable('2026-11-15T10:00:00+00:00'));
        $dueTonight = $this->round('2026-11-20T21:00:00+00:00');

        $called = $caller->call([$late, $dueTonight], new DateTimeImmutable('2026-11-15T10:15:00+00:00'));

        $this->assertSame([[], null], [$called, $dueTonight->buddyCallSentAt()]);
    }

    /**
     * Jan walked the first round when it was called, so its call is no news after a withdrawal.
     */
    #[Test]
    public function it_does_not_ask_a_member_to_join_the_round_they_left(): void
    {
        $other = Uuid::v7();
        $round = $this->round('2026-11-20T21:00:00+00:00', $this->jan);
        $caller = $this->caller();
        $caller->call([$round], new DateTimeImmutable(self::DUE));
        $round->signUp($other, new DateTimeImmutable('2026-11-16T07:00:00+00:00'));
        $round->withdraw($this->jan, new DateTimeImmutable('2026-11-16T07:30:00+00:00'));

        $caller->call([$round], new DateTimeImmutable(self::NEXT_DAY));

        $this->assertEquals([$this->mail($this->piet, $round)], $this->notifier->sent);
    }

    #[Test]
    public function it_leaves_out_a_round_that_found_its_buddy(): void
    {
        $staffed = $this->round('2026-11-20T21:00:00+00:00');
        $staffed->signUp(Uuid::v7(), new DateTimeImmutable('2026-11-11T09:00:00+00:00'));
        $due = $this->round('2026-11-20T21:00:00+00:00');

        $this->caller()->call([$staffed, $due], new DateTimeImmutable(self::DUE));

        $this->assertEquals([$this->mail($this->jan, $due), $this->mail($this->piet, $due)], $this->notifier->sent);
    }

    /**
     * Without subscribers the call counts as made, so the scheduler does not weigh the round on every run.
     */
    #[Test]
    public function it_marks_the_call_as_made_when_nobody_subscribes(): void
    {
        $round = $this->round('2026-11-20T21:00:00+00:00');

        $called = $this->caller([])->call([$round], new DateTimeImmutable(self::DUE));

        $this->assertEquals([[new CalledRound($round, 0)], new DateTimeImmutable(self::DUE)], [$called, $round->buddyCallSentAt()]);
    }

    /**
     * Two runs at once that claim in one order wait for each other; in two orders they would deadlock.
     */
    #[Test]
    public function it_claims_the_mail_of_the_members_in_the_order_of_their_ids(): void
    {
        $this->caller([$this->piet, $this->jan])->call([$this->round('2026-11-20T21:00:00+00:00')], new DateTimeImmutable(self::DUE));

        $this->assertSame([$this->jan->toRfc4122(), $this->piet->toRfc4122()], $this->mailings->claimed);
    }

    /**
     * A round planned an hour after Jan and Piet got the mail of 15 November.
     */
    private function missedOnTheDayOfTheMail(BuddyCaller $caller): Round
    {
        $caller->call([$this->round('2026-11-20T21:00:00+00:00')], new DateTimeImmutable(self::DUE));
        $late = $this->round('2026-11-16T20:00:00+00:00', createdAt: '2026-11-15T22:00:00+00:00');
        $caller->call([$late], new DateTimeImmutable('2026-11-15T22:00:00+00:00'));

        return $late;
    }

    private function round(string $startsAt, ?Uuid $walker = null, string $createdAt = '2026-11-10T09:00:00+00:00'): Round
    {
        return Round::plan(
            new RoundStart(new DateTimeImmutable($startsAt)),
            $walker ?? Uuid::v7(),
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            new DateTimeImmutable($createdAt),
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
            $this->mailings,
        );
    }
}
