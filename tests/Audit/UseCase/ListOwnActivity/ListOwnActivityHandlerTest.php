<?php

declare(strict_types=1);

namespace App\Tests\Audit\UseCase\ListOwnActivity;

use App\Audit\Domain\AuditEntry;
use App\Audit\UseCase\ListOwnActivity\ListOwnActivity;
use App\Audit\UseCase\ListOwnActivity\ListOwnActivityHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\Actor;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Channel;
use App\Tests\Audit\Fake\RecordingAuditEntryRepository;
use App\Tests\Shared\Fake\FixedExecutionContext;
use App\Tests\Shared\Fake\RecordingRoundDirectory;
use ArrayObject;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class ListOwnActivityHandlerTest extends TestCase
{
    private RecordingAuditEntryRepository $entries;
    private Uuid $jan;

    #[Override]
    protected function setUp(): void
    {
        $this->entries = new RecordingAuditEntryRepository();
        $this->jan = Uuid::v7();
    }

    #[Test]
    public function it_lists_what_the_member_did_in_local_time_without_what_others_did(): void
    {
        $round = Uuid::v7();
        $this->entry($this->jan, new AuditedAction('round.walker_joined', 'round', $round), '2026-11-15T21:00:00+00:00');
        $this->entry(Uuid::v7(), new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-15T22:00:00+00:00');

        $output = $this->handler()(new ListOwnActivity());

        $this->assertEquals(
            [[
                'occurredAt' => '2026-11-15T22:00:00+01:00',
                'action' => 'round.walker_joined',
                'subjectType' => 'round',
                'subjectId' => $round->toRfc4122(),
                'roundStartsAt' => null,
                'channel' => 'web',
                'changes' => new ArrayObject(),
            ]],
            $output->entries,
        );
    }

    #[Test]
    public function it_leaves_out_who_another_member_is_and_what_changed_for_them(): void
    {
        $this->entry($this->jan, new AuditedAction('member.roles_changed', 'member', Uuid::v7(), ['roles' => ['old' => 'walker', 'new' => 'walker,admin']]));

        $output = $this->handler()(new ListOwnActivity());

        $line = $output->entries[0] ?? null;
        $this->assertNotNull($line);
        $this->assertSame(['member.roles_changed', null, []], [$line['action'], $line['subjectId'], $line['changes']->getArrayCopy()]);
    }

    /**
     * A coordinator plans a round for another member and signs members up and off.
     */
    #[Test]
    public function it_leaves_out_which_other_member_walks_a_round(): void
    {
        $other = Uuid::v7()->toRfc4122();
        $startsAt = ['old' => null, 'new' => '2026-11-20T21:00:00+00:00'];
        $this->entry($this->jan, new AuditedAction('round.created', 'round', Uuid::v7(), [
            'startsAt' => $startsAt,
            'firstWalker' => ['old' => null, 'new' => $other],
        ]), '2026-11-15T12:00:03+00:00');
        $this->entry($this->jan, new AuditedAction('participation.signed_up', 'round', Uuid::v7(), ['walker' => [
            'old' => null,
            'new' => $other,
        ]]), '2026-11-15T12:00:02+00:00');
        $this->entry($this->jan, new AuditedAction('participation.walker_removed', 'round', Uuid::v7(), ['walker' => [
            'old' => $other,
            'new' => null,
        ]]), '2026-11-15T12:00:01+00:00');

        $output = $this->handler()(new ListOwnActivity());

        $this->assertSame(
            [['startsAt' => $startsAt], [], []],
            \array_map(static fn(array $entry): array => $entry['changes']->getArrayCopy(), $output->entries),
        );
    }

    #[Test]
    public function it_shows_that_the_member_walks_a_round_themselves(): void
    {
        $walker = ['walker' => ['old' => null, 'new' => $this->jan->toRfc4122()]];
        $this->entry($this->jan, new AuditedAction('participation.signed_up', 'round', Uuid::v7(), $walker));

        $output = $this->handler()(new ListOwnActivity());

        $this->assertSame($walker, ($output->entries[0]['changes'] ?? null)?->getArrayCopy());
    }

    #[Test]
    public function it_shows_what_changed_for_the_member_themselves(): void
    {
        $this->entry($this->jan, new AuditedAction('member.consent_changed', 'member', $this->jan, ['consentContactShare' => ['old' => false, 'new' => true]]));

        $output = $this->handler()(new ListOwnActivity());

        $this->assertSame(['consentContactShare' => ['old' => false, 'new' => true]], ($output->entries[0]['changes'] ?? null)?->getArrayCopy());
    }

    /**
     * A deleted round has no start, and neither has an entry about anything but a round.
     */
    #[Test]
    public function it_tells_when_the_round_of_an_entry_starts_in_local_time(): void
    {
        $round = Uuid::v7();
        $this->entry($this->jan, new AuditedAction('participation.signed_up', 'round', $round), '2026-07-01T12:00:03+00:00');
        $this->entry($this->jan, new AuditedAction('round.created', 'round', Uuid::v7()), '2026-07-01T12:00:02+00:00');
        $this->entry($this->jan, new AuditedAction('api_token.created', 'api_token', Uuid::v7()), '2026-07-01T12:00:01+00:00');

        $output = $this->handler(new RecordingRoundDirectory([$round->toRfc4122() => new DateTimeImmutable('2026-07-02T20:00:00+00:00')]))(
            new ListOwnActivity(),
        );

        $this->assertSame(
            [
                ['participation.signed_up', '2026-07-02T22:00:00+02:00'],
                ['round.created',           null],
                ['api_token.created',       null],
            ],
            \array_map(static fn(array $entry): array => [$entry['action'], $entry['roundStartsAt']], $output->entries),
        );
    }

    /**
     * The entry that only shows there is a next page is not on this one.
     */
    #[Test]
    public function it_asks_once_for_the_rounds_on_the_page_each_round_once(): void
    {
        $onNextPage = Uuid::v7();
        $round = Uuid::v7();
        $this->entry($this->jan, new AuditedAction('round.created', 'round', $onNextPage), '2026-11-15T11:00:00+00:00');
        for ($i = 0; $i < ListOwnActivityHandler::PAGE_SIZE; ++$i) {
            $this->entry($this->jan, new AuditedAction('comment.added', 'round', $round));
        }
        $rounds = new RecordingRoundDirectory();

        $this->handler($rounds)(new ListOwnActivity());

        $this->assertSame([[$round->toRfc4122()]], $rounds->asked);
    }

    /**
     * The next page starts after the last entry of this one, so what the member does in between repeats no line.
     */
    #[Test]
    public function it_continues_after_the_last_entry_shown_whatever_was_recorded_since(): void
    {
        for ($i = 0; $i <= ListOwnActivityHandler::PAGE_SIZE; ++$i) {
            $this->entry($this->jan, new AuditedAction('round.created', 'round', Uuid::v7()), \sprintf('2026-11-15T12:00:%02d+00:00', $i));
        }

        $first = $this->handler()(new ListOwnActivity());
        $this->entry($this->jan, new AuditedAction('comment.added', 'round', Uuid::v7()), '2026-11-15T12:05:00+00:00');
        $second = $this->handler()(new ListOwnActivity($first->next));

        $this->assertCount(50, $first->entries);
        $this->assertSame(['2026-11-15T13:00:00+01:00'], \array_column($second->entries, 'occurredAt'));
        $this->assertNull($second->next);
    }

    #[Test]
    public function it_tells_entries_of_the_same_second_apart(): void
    {
        for ($i = 0; $i <= ListOwnActivityHandler::PAGE_SIZE; ++$i) {
            $this->entry($this->jan, new AuditedAction('round.created', 'round', Uuid::v7()));
        }

        $first = $this->handler()(new ListOwnActivity());
        $second = $this->handler()(new ListOwnActivity($first->next));

        $this->assertCount(51, \array_unique([...\array_column($first->entries, 'subjectId'), ...\array_column($second->entries, 'subjectId')]));
    }

    /**
     * @return iterable<string, array{channel: Channel, actions: list<string>}>
     */
    public static function channels(): iterable
    {
        yield 'the browser' => ['channel' => Channel::Web, 'actions' => ['api_token.created', 'round.created']];
        yield 'the console' => ['channel' => Channel::Console, 'actions' => ['api_token.created', 'round.created']];
        yield 'the API with a token' => ['channel' => Channel::Api, 'actions' => ['round.created']];
        yield 'MCP with a token' => ['channel' => Channel::Mcp, 'actions' => ['round.created']];
    }

    /**
     * @param list<string> $actions
     */
    #[DataProvider('channels')]
    #[Test]
    public function it_leaves_out_what_the_member_did_with_tokens_for_whoever_holds_one(Channel $channel, array $actions): void
    {
        $this->entry($this->jan, new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-15T12:00:00+00:00');
        $this->entry($this->jan, new AuditedAction('api_token.created', 'api_token', Uuid::v7()), '2026-11-15T12:00:01+00:00');

        $output = $this->handler(channel: $channel)(new ListOwnActivity());

        $this->assertSame($actions, \array_column($output->entries, 'action'));
    }

    #[Test]
    public function it_fills_a_page_past_the_entries_it_leaves_out(): void
    {
        for ($i = 0; $i < ListOwnActivityHandler::PAGE_SIZE; ++$i) {
            $this->entry($this->jan, new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-15T12:00:00+00:00');
        }
        $this->entry($this->jan, new AuditedAction('api_token.created', 'api_token', Uuid::v7()), '2026-11-15T12:00:01+00:00');

        $output = $this->handler(channel: Channel::Api)(new ListOwnActivity());

        $this->assertSame([50, null], [\count($output->entries), $output->next]);
    }

    #[Test]
    public function it_refuses_when_nobody_acts(): void
    {
        $this->expectException(AccessDenied::class);

        new ListOwnActivityHandler($this->entries, new RecordingRoundDirectory(), new FixedExecutionContext())(new ListOwnActivity());
    }

    private function entry(Uuid $actor, AuditedAction $action, string $at = '2026-11-15T12:00:00+00:00'): void
    {
        $this->entries->add(AuditEntry::of($action, $actor, 'Jan B.', Channel::Web, new DateTimeImmutable($at)));
    }

    private function handler(
        RecordingRoundDirectory $rounds = new RecordingRoundDirectory(),
        Channel $channel = Channel::Web,
    ): ListOwnActivityHandler {
        return new ListOwnActivityHandler($this->entries, $rounds, new FixedExecutionContext(new Actor($this->jan, []), $channel));
    }
}
