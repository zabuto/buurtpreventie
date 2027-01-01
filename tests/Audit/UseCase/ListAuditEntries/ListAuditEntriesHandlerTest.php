<?php

declare(strict_types=1);

namespace App\Tests\Audit\UseCase\ListAuditEntries;

use App\Audit\Domain\AuditEntry;
use App\Audit\Domain\TooManyEntries;
use App\Audit\UseCase\ListAuditEntries\ListAuditEntries;
use App\Audit\UseCase\ListAuditEntries\ListAuditEntriesHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Channel;
use App\Tests\Audit\Fake\RecordingAuditEntryRepository;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\FixedExecutionContext;
use App\Tests\Shared\Fake\ImmediateTransaction;
use ArrayObject;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

final class ListAuditEntriesHandlerTest extends TestCase
{
    /**
     * Half a second into the second, as a request rarely starts on a whole one.
     */
    private const string NOW = '2026-11-16T12:00:00.500000+00:00';

    private RecordingAuditEntryRepository $entries;
    private ImmediateTransaction $transaction;
    private Uuid $jan;

    #[Override]
    protected function setUp(): void
    {
        $this->entries = new RecordingAuditEntryRepository();
        $this->transaction = new ImmediateTransaction();
        $this->jan = Uuid::v7();
    }

    #[Test]
    public function it_lists_the_entries_newest_first_in_local_time(): void
    {
        $member = Uuid::v7();
        $this->stored(new AuditedAction('member.roles_changed', 'member', $member, ['roles' => [
            'old' => 'walker',
            'new' => 'walker,coordinator',
        ]]), '2026-11-14T12:00:00+00:00');
        $this->stored(new AuditedAction('member.added', 'member', $member), '2026-11-13T12:00:00+00:00');

        $output = $this->handler()(new ListAuditEntries());

        $this->assertEquals(
            [
                'occurredAt' => '2026-11-14T13:00:00+01:00',
                'action' => 'member.roles_changed',
                'actor' => 'member',
                'actorId' => $this->jan->toRfc4122(),
                'actorName' => 'Jan B.',
                'subjectType' => 'member',
                'subjectId' => $member->toRfc4122(),
                'channel' => 'web',
                'changes' => new ArrayObject(['roles' => ['old' => 'walker', 'new' => 'walker,coordinator']]),
            ],
            $output->entries[0] ?? null,
        );
        $this->assertSame(['member.roles_changed', 'member.added'], \array_column($output->entries, 'action'));
    }

    #[Test]
    public function it_narrows_the_log_to_one_member_action_and_period(): void
    {
        $this->stored(new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-14T12:00:00+00:00');
        $this->stored(new AuditedAction('round.deleted', 'round', Uuid::v7()), '2026-11-14T12:00:00+00:00');
        $this->stored(new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-10T12:00:00+00:00');
        $this->entries->add(AuditEntry::of(
            new AuditedAction('round.created', 'round', Uuid::v7()),
            Uuid::v7(),
            'Piet V.',
            Channel::Web,
            new DateTimeImmutable('2026-11-14T12:00:00+00:00'),
        ));

        $output = $this->handler()(new ListAuditEntries(
            member: $this->jan->toRfc4122(),
            action: 'round.created',
            from: '2026-11-13T00:00:00+01:00',
            to: '2026-11-15T00:00:00+01:00',
        ));

        $this->assertSame([['round.created', '2026-11-14T13:00:00+01:00']], \array_map(
            static fn(array $entry): array => [$entry['action'], $entry['occurredAt']],
            $output->entries,
        ));
    }

    #[Test]
    public function it_gives_a_page_of_fifty_with_the_number_of_the_next(): void
    {
        for ($minute = 0; $minute < 51; ++$minute) {
            $this->stored(new AuditedAction('round.created', 'round', Uuid::v7()), \sprintf('2026-11-14T12:%02d:00+00:00', $minute));
        }

        $first = $this->handler()(new ListAuditEntries());
        $second = $this->handler()(new ListAuditEntries(page: 2));

        $this->assertSame([50, 2, 1, null], [\count($first->entries), $first->nextPage, \count($second->entries), $second->nextPage]);
    }

    /**
     * The frontend shows "removed member" for an erased member and "system" for the app itself.
     */
    #[Test]
    public function it_tells_an_erased_member_and_the_system_apart(): void
    {
        $this->stored(new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-14T12:00:00+00:00')->eraseActorName();
        $this->entries->add(AuditEntry::of(
            new AuditedAction('round.buddy_call_sent', 'round', Uuid::v7()),
            null,
            null,
            Channel::Console,
            new DateTimeImmutable('2026-11-13T12:00:00+00:00'),
        ));

        $output = $this->handler()(new ListAuditEntries());

        $this->assertSame([
            ['removed_member', null],
            ['system',         null],
        ], \array_map(
            static fn(array $entry): array => [$entry['actor'], $entry['actorName']],
            $output->entries,
        ));
    }

    #[Test]
    public function it_gives_every_matching_entry_at_once_for_the_csv_file(): void
    {
        $this->storedMany(51);

        $output = $this->handler()(new ListAuditEntries(allEntries: true));

        $this->assertSame([51, null], [\count($output->entries), $output->nextPage]);
    }

    /**
     * A file read while it is sent ends early without a sign when the connection to the database drops.
     */
    #[Test]
    public function it_reads_every_entry_of_the_file_in_one_transaction_before_it_answers(): void
    {
        $entry = $this->stored(new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-14T12:00:00+00:00');

        $output = $this->handler()(new ListAuditEntries(allEntries: true));
        $this->entries->replace($entry, null);

        $this->assertSame([$entry->subjectId()->toRfc4122()], \array_column($output->entries, 'subjectId'));
        $this->assertSame([1], $this->transaction->depths);
    }

    /**
     * The log stores whole seconds: the file ends before the second of the request, so it holds the whole of every
     * second it covers.
     */
    #[Test]
    public function it_leaves_out_of_the_file_what_is_recorded_from_the_second_of_the_request(): void
    {
        $before = $this->stored(new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-16T11:59:59+00:00');
        $this->stored(new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-16T12:00:00+00:00');
        $this->stored(new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-16T12:00:01+00:00');

        $output = $this->handler()(new ListAuditEntries(allEntries: true));

        $this->assertSame([$before->subjectId()->toRfc4122()], \array_column($output->entries, 'subjectId'));
    }

    #[Test]
    public function it_keeps_an_end_before_the_request_for_the_file(): void
    {
        $inside = $this->stored(new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-13T12:00:00+00:00');
        $this->stored(new AuditedAction('round.created', 'round', Uuid::v7()), '2026-11-14T12:00:00+00:00');

        $output = $this->handler()(new ListAuditEntries(to: '2026-11-14T00:00:00+00:00', allEntries: true));

        $this->assertSame([$inside->subjectId()->toRfc4122()], \array_column($output->entries, 'subjectId'));
    }

    #[Test]
    public function it_gives_the_most_entries_it_allows_at_once(): void
    {
        $this->storedMany(ListAuditEntriesHandler::MOST_ENTRIES_AT_ONCE);

        $output = $this->handler()(new ListAuditEntries(allEntries: true));

        $this->assertCount(ListAuditEntriesHandler::MOST_ENTRIES_AT_ONCE, $output->entries);
    }

    /**
     * A file cut short would look complete to whoever reads it, so the admin narrows the filter instead.
     */
    #[Test]
    public function it_refuses_more_entries_at_once_than_it_allows_and_says_how_many_match(): void
    {
        $this->storedMany(ListAuditEntriesHandler::MOST_ENTRIES_AT_ONCE + 1);

        try {
            $this->handler()(new ListAuditEntries(allEntries: true));
            $this->fail('Every entry was given.');
        } catch (TooManyEntries $refusal) {
            $this->assertSame(['count' => ListAuditEntriesHandler::MOST_ENTRIES_AT_ONCE + 1], $refusal->details());
        }
    }

    #[Test]
    public function it_gives_a_page_whatever_the_number_of_entries(): void
    {
        $this->storedMany(ListAuditEntriesHandler::MOST_ENTRIES_AT_ONCE + 1);

        $output = $this->handler()(new ListAuditEntries());

        $this->assertSame([ListAuditEntriesHandler::PAGE_SIZE, 2], [\count($output->entries), $output->nextPage]);
    }

    #[Test]
    public function it_refuses_whoever_may_not_view_the_log(): void
    {
        $authorization = FakeAuthorization::refusing();

        try {
            $this->handler($authorization)(new ListAuditEntries());
            $this->fail('The log was given.');
        } catch (AccessDenied) {
            $this->assertSame([['audit.view', null]], $authorization->asked);
        }
    }

    private function stored(AuditedAction $action, string $at): AuditEntry
    {
        $entry = AuditEntry::of($action, $this->jan, 'Jan B.', Channel::Web, new DateTimeImmutable($at));
        $this->entries->add($entry);

        return $entry;
    }

    private function storedMany(int $count): void
    {
        $at = new DateTimeImmutable('2026-11-01T00:00:00+00:00');
        for ($index = 0; $index < $count; ++$index) {
            $this->entries->add(AuditEntry::of(
                new AuditedAction('round.created', 'round', Uuid::v7()),
                $this->jan,
                'Jan B.',
                Channel::Web,
                $at->modify(\sprintf('+%d seconds', $index)),
            ));
        }
    }

    /**
     * @return iterable<string, array{Channel, bool, list<string>}>
     */
    public static function channelsAndFormats(): iterable
    {
        yield 'a page in the browser' => [Channel::Web, false, ['member.changed', 'api_token.created']];
        yield 'a file in the browser' => [Channel::Web, true, ['member.changed', 'api_token.created']];
        yield 'a page with a token' => [Channel::Api, false, ['member.changed']];
        yield 'a file with a token' => [Channel::Api, true, ['member.changed']];
    }

    /**
     * Tokens are managed in the browser only, and an entry about one tells its name, scopes and end.
     *
     * @param list<string> $actions
     */
    #[DataProvider('channelsAndFormats')]
    #[Test]
    public function it_leaves_out_every_entry_about_a_token_for_a_request_with_an_api_token(Channel $channel, bool $allEntries, array $actions): void
    {
        $actor = Uuid::v7();
        foreach (['api_token.created' => 'api_token', 'member.changed' => 'member'] as $action => $subject) {
            $this->entries->add(AuditEntry::of(
                new AuditedAction($action, $subject, Uuid::v7(), []),
                $actor,
                'Anna S.',
                Channel::Web,
                new DateTimeImmutable('member' === $subject ? '2026-11-14T10:00:00+00:00' : '2026-11-14T09:00:00+00:00'),
            ));
        }

        $output = $this->handler(channel: $channel)(new ListAuditEntries(allEntries: $allEntries));

        $this->assertSame($actions, \array_column($output->entries, 'action'));
    }

    private function handler(?FakeAuthorization $authorization = null, Channel $channel = Channel::Web): ListAuditEntriesHandler
    {
        return new ListAuditEntriesHandler(
            $this->entries,
            $authorization ?? FakeAuthorization::granting(),
            $this->transaction,
            new MockClock(self::NOW),
            new FixedExecutionContext(null, $channel),
        );
    }
}
