<?php

declare(strict_types=1);

namespace App\Tests\Patrol\UseCase\NotifyBuddyNeeded;

use App\Patrol\Domain\Round\BuddyCaller;
use App\Patrol\Domain\Round\Round;
use App\Patrol\UseCase\NotifyBuddyNeeded\NotifyBuddyNeeded;
use App\Patrol\UseCase\NotifyBuddyNeeded\NotifyBuddyNeededHandler;
use App\Settings\Domain\Setting;
use App\Settings\UseCase\GetOpenRoundsMailHour\GetOpenRoundsMailHourHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Notification;
use App\Tests\Patrol\Domain\Round\RoundFixture;
use App\Tests\Patrol\Fake\InMemoryBuddyMailDays;
use App\Tests\Patrol\Fake\InMemoryRoundRepository;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\FixedMemberDirectory;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use App\Tests\Shared\Fake\RecordingNotifier;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

/**
 * The round of RoundFixture starts on 20 November at 22:00 local time and was created on 10 November, so its buddy
 * call is due five days ahead, on 15 November at 9:00: 8:00 in UTC.
 */
final class NotifyBuddyNeededHandlerTest extends TestCase
{
    private const string DUE = '2026-11-15T08:00:00+00:00';
    private const string NEXT_DAY = '2026-11-16T08:00:00+00:00';
    private const string BEFORE_DUE = '2026-11-15T07:59:59+00:00';

    private InMemoryRoundRepository $rounds;
    private InMemoryBuddyMailDays $mailDays;
    private InMemorySettingRepository $settings;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private RecordingNotifier $notifier;
    private Uuid $jan;
    private Uuid $piet;

    #[Override]
    protected function setUp(): void
    {
        $this->rounds = new InMemoryRoundRepository();
        $this->mailDays = new InMemoryBuddyMailDays();
        $this->settings = new InMemorySettingRepository();
        $this->transaction = new ImmediateTransaction();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->notifier = new RecordingNotifier();
        $this->jan = Uuid::v7();
        $this->piet = Uuid::v7();
    }

    #[Test]
    public function it_calls_the_subscribers_who_do_not_walk_a_due_round_that_seeks_a_buddy(): void
    {
        $round = $this->round(RoundFixture::withWalkers($this->jan, 1));

        $this->handler([$this->jan, $this->piet])(new NotifyBuddyNeeded());

        $this->assertEquals([$this->mail($round)], $this->notifier->sent);
    }

    #[Test]
    public function it_skips_a_round_whose_call_is_not_due(): void
    {
        $round = $this->round(RoundFixture::withWalkers($this->jan, 1));

        $this->handler([$this->piet], now: self::BEFORE_DUE)(new NotifyBuddyNeeded());

        $this->assertSame([[], [], null], [$this->notifier->sent, $this->auditTrail->recorded, $round->buddyCallSentAt()]);
    }

    #[Test]
    public function it_skips_a_staffed_round(): void
    {
        $round = $this->round(RoundFixture::withWalkers($this->jan, 2));

        $this->handler([$this->piet])(new NotifyBuddyNeeded());

        $this->assertSame([[], [], null], [$this->notifier->sent, $this->auditTrail->recorded, $round->buddyCallSentAt()]);
    }

    #[Test]
    public function it_skips_a_round_whose_call_went_out(): void
    {
        $round = RoundFixture::withWalkers($this->jan, 1);
        $round->markBuddyCallSent(new DateTimeImmutable(RoundFixture::CREATED_AT));
        $this->round($round);

        $this->handler([$this->piet])(new NotifyBuddyNeeded());

        $this->assertSame([[], []], [$this->notifier->sent, $this->auditTrail->recorded]);
    }

    /**
     * A round that lost its buddy in the evening is due at once, and without the hour everyone would get its mail at night.
     */
    #[Test]
    public function it_waits_for_the_hour_of_the_day_with_a_round_due_since_an_earlier_day(): void
    {
        $round = $this->round(RoundFixture::withWalkers($this->jan, 1));

        $this->handler([$this->piet], now: '2026-11-16T07:59:59+00:00')(new NotifyBuddyNeeded());
        $early = $this->notifier->sent;
        $this->handler([$this->piet], now: self::NEXT_DAY)(new NotifyBuddyNeeded());

        $this->assertEquals([[], [$this->mail($round)]], [$early, $this->notifier->sent]);
    }

    #[Test]
    public function it_mails_from_the_hour_the_association_set(): void
    {
        $this->settings->add(Setting::of('patrol.open_rounds_mail_hour', '18'));
        $round = $this->round(RoundFixture::withWalkers($this->jan, 1));

        $this->handler([$this->piet], now: '2026-11-15T16:59:59+00:00')(new NotifyBuddyNeeded());
        $early = $this->notifier->sent;
        $this->handler([$this->piet], now: '2026-11-15T17:00:00+00:00')(new NotifyBuddyNeeded());

        $this->assertEquals([[], [$this->mail($round)]], [$early, $this->notifier->sent]);
    }

    #[Test]
    public function it_mails_when_the_first_run_of_the_day_is_late(): void
    {
        $round = $this->round(RoundFixture::withWalkers($this->jan, 1));

        $this->handler([$this->piet], now: '2026-11-15T13:20:00+00:00')(new NotifyBuddyNeeded());

        $this->assertEquals([$this->mail($round)], $this->notifier->sent);
    }

    /**
     * The first run from the hour on is the turn of the day, also when it mails nothing. A round that seeks a buddy
     * later that day waits for the next one, whether a buddy left or the admin moved the hour.
     */
    #[Test]
    public function it_keeps_a_round_that_comes_up_after_the_turn_of_the_day_for_the_next_day(): void
    {
        $this->handler([$this->piet])(new NotifyBuddyNeeded());
        $round = $this->round(RoundFixture::withWalkers($this->jan, 1));

        $this->handler([$this->piet], now: '2026-11-15T21:00:00+00:00')(new NotifyBuddyNeeded());
        $evening = [$this->notifier->sent, $round->buddyCallSentAt()];
        $this->handler([$this->piet], now: self::NEXT_DAY)(new NotifyBuddyNeeded());

        $this->assertSame([[], null], $evening);
        $this->assertEquals([$this->mail($round)], $this->notifier->sent);
    }

    #[Test]
    public function it_records_the_buddy_call_with_the_number_of_recipients(): void
    {
        $round = $this->round(RoundFixture::withWalkers($this->jan, 1));

        $this->handler([$this->jan, $this->piet, Uuid::v7()])(new NotifyBuddyNeeded());

        $this->assertEquals(
            [new AuditedAction('round.buddy_call_sent', 'round', $round->id(), ['recipients' => ['old' => null, 'new' => 2]])],
            $this->auditTrail->recorded,
        );
    }

    #[Test]
    public function it_changes_nothing_when_access_is_denied(): void
    {
        $round = $this->round(RoundFixture::withWalkers($this->jan, 1));
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler([$this->piet], authorization: $authorization)(new NotifyBuddyNeeded());
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertEquals([['round.notify_buddy_needed', null]], $authorization->asked);
        $this->assertSame([[], [], null], [$this->notifier->sent, $this->auditTrail->recorded, $round->buddyCallSentAt()]);
    }

    private function round(Round $round): Round
    {
        $this->rounds->add($round);

        return $round;
    }

    private function mail(Round $round): Notification
    {
        return new Notification($this->piet, 'round.buddy_needed', ['roundIds' => $round->id()->toRfc4122()]);
    }

    /**
     * @param list<Uuid> $subscribers
     */
    private function handler(array $subscribers, string $now = self::DUE, ?FakeAuthorization $authorization = null): NotifyBuddyNeededHandler
    {
        return new NotifyBuddyNeededHandler(
            $this->rounds,
            new BuddyCaller(new FixedMemberDirectory(openRoundSubscribers: $subscribers), $this->notifier),
            $this->mailDays,
            new GetOpenRoundsMailHourHandler($this->settings),
            $authorization ?? FakeAuthorization::granting(),
            $this->auditTrail,
            $this->transaction,
            new MockClock($now),
        );
    }
}
