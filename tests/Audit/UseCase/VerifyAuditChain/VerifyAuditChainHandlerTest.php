<?php

declare(strict_types=1);

namespace App\Tests\Audit\UseCase\VerifyAuditChain;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\AuditEntry;
use App\Audit\Infrastructure\HmacChainHasher;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChain;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainHandler;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainOutput;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditKind;
use App\Shared\Domain\Channel;
use App\Tests\Audit\Fake\RecordingAuditEntryRepository;
use App\Tests\Audit\Fake\TamperedEntry;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\ImmediateTransaction;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * @phpstan-import-type VerifiedChain from VerifyAuditChainOutput
 */
final class VerifyAuditChainHandlerTest extends TestCase
{
    private RecordingAuditEntryRepository $entries;
    private HmacChainHasher $hasher;

    #[Override]
    protected function setUp(): void
    {
        $this->entries = new RecordingAuditEntryRepository();
        $this->hasher = new HmacChainHasher('audit-key');
    }

    #[Test]
    public function it_reports_an_intact_chain_through_the_last_entry_on_the_local_clock(): void
    {
        $this->appended(3);

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame(
            [true, 3, '2026-11-15T13:03:00+01:00', 3, 3, null, null],
            [
                $output->intact,
                $output->actions['intactThrough'],
                $output->actions['intactThroughAt'],
                $output->actions['checked'],
                $output->actions['lastPosition'],
                $output->actions['breakReason'],
                $output->actions['breakPosition'],
            ],
        );
    }

    #[Test]
    public function it_reports_the_first_entry_that_does_not_hold_and_why(): void
    {
        $entries = $this->appended(3);
        $this->entries->replace($entries[1], TamperedEntry::of($entries[1], ['action' => 'round.deleted']));

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame(
            [false, 1, 'changed_content', 2],
            [$output->intact, $output->actions['intactThrough'], $output->actions['breakReason'], $output->actions['breakPosition']],
        );
    }

    /**
     * The chain is read 500 entries at a time; an entry whose hash does not fit is judged by the one after it, which
     * may be the first of the next batch.
     */
    #[Test]
    public function it_judges_the_last_entry_of_a_batch_by_the_first_entry_of_the_next(): void
    {
        $entries = $this->appended(501);
        $this->entries->replace($entries[499], TamperedEntry::of($entries[499], ['action' => 'round.deleted']));

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame(['changed_content', 500], [$output->actions['breakReason'], $output->actions['breakPosition']]);
    }

    #[Test]
    public function it_checks_every_batch_of_a_long_chain(): void
    {
        $this->appended(1001);

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame([true, 1001, 1001], [$output->intact, $output->actions['intactThrough'], $output->actions['checked']]);
    }

    #[Test]
    public function it_reports_the_first_position_when_the_log_starts_at_a_later_one(): void
    {
        $entries = $this->appended(3);
        $this->entries->replace($entries[0], null);

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame(
            [false, 0, 0, 'missing_entry', 1],
            [
                $output->intact,
                $output->actions['intactThrough'],
                $output->actions['checked'],
                $output->actions['breakReason'],
                $output->actions['breakPosition'],
            ],
        );
    }

    #[Test]
    public function it_reports_a_first_entry_without_a_hash(): void
    {
        $entries = $this->appended(2);
        $this->entries->replace($entries[0], TamperedEntry::of($entries[0], ['chainHash' => null, 'changesHash' => null]));

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame([false, 'inserted_or_relinked', 1], [$output->intact, $output->actions['breakReason'], $output->actions['breakPosition']]);
    }

    #[Test]
    public function it_reports_an_empty_log_as_intact(): void
    {
        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame([true, 0, null, 0], [
            $output->intact,
            $output->actions['intactThrough'],
            $output->actions['intactThroughAt'],
            $output->actions['checked'],
        ]);
    }

    #[Test]
    public function it_counts_the_entries_whose_changes_were_erased(): void
    {
        $entries = $this->appended(2);
        $entries[0]->eraseChanges();

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame([true, 1], [$output->intact, $output->actions['erased']]);
    }

    /**
     * @return iterable<string, array{int, bool}>
     */
    public static function positionsBeforeTheFirst(): iterable
    {
        yield 'position 0 with a hash' => [0, true];
        yield 'position 0 without a hash' => [0, false];
        yield 'a negative position' => [-4, false];
    }

    #[DataProvider('positionsBeforeTheFirst')]
    #[Test]
    public function it_reports_an_entry_before_the_first_position(int $position, bool $hashed): void
    {
        $entries = $this->appended(1);
        $this->entries->add(TamperedEntry::of($hashed ? $entries[0] : $this->entry(2), ['chainPosition' => $position]));

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame([false, 'inserted_or_relinked', $position], [$output->intact, $output->actions['breakReason'], $output->actions['breakPosition']]);
    }

    #[Test]
    public function it_reports_each_chain_on_its_own(): void
    {
        $this->appended(2);
        $this->appended(3, AuditKind::Login);

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame(
            [true, [true, 2, 2, 2], [true, 3, 3, 3], 0],
            [$output->intact, self::summary($output->actions), self::summary($output->logins), $output->outsideChains],
        );
    }

    #[Test]
    public function it_fails_on_a_login_that_changed_while_the_actions_hold(): void
    {
        $this->appended(2);
        $logins = $this->appended(3, AuditKind::Login);
        $this->entries->replace($logins[1], TamperedEntry::of($logins[1], ['action' => 'account.login_failed']));

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame(
            [false, true, 'changed_content', 2],
            [$output->intact, $output->actions['intact'], $output->logins['breakReason'], $output->logins['breakPosition']],
        );
    }

    #[Test]
    public function it_reports_a_login_before_the_first_position(): void
    {
        $logins = $this->appended(1, AuditKind::Login);
        $this->entries->add(TamperedEntry::of($logins[0], ['chainPosition' => 0]));

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame(
            [false, null, 0],
            [$output->intact, $output->actions['breakPosition'], $output->logins['breakPosition']],
        );
    }

    /**
     * No walk along a chain meets such an entry, so without the count it would stand in the log unnoticed.
     */
    #[Test]
    public function it_fails_on_an_entry_in_a_chain_the_app_does_not_know(): void
    {
        $entries = $this->appended(1);
        $this->entries->add(TamperedEntry::of($entries[0], ['chain' => 'visits']));

        $output = $this->handler()(new VerifyAuditChain());

        $this->assertSame(
            [false, true, true, 1],
            [$output->intact, $output->actions['intact'], $output->logins['intact'], $output->outsideChains],
        );
    }

    #[Test]
    public function it_checks_nothing_when_access_is_denied(): void
    {
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)(new VerifyAuditChain());
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertEquals([['audit.verify', null]], $authorization->asked);
    }

    /**
     * @param VerifiedChain $chain
     *
     * @return array{bool, int, int, int} whether the chain holds, through which entry, how many hold and the last position
     */
    private static function summary(array $chain): array
    {
        return [$chain['intact'], $chain['intactThrough'], $chain['checked'], $chain['lastPosition']];
    }

    /**
     * @return list<AuditEntry> entries linked after the head of their chain and appended, a minute apart
     */
    private function appended(int $count, AuditKind $kind = AuditKind::Action): array
    {
        $entries = [];
        for ($minute = 1; $minute <= $count; ++$minute) {
            $entry = $this->entry($minute, $kind);
            $entry->link($this->entries->lockHead(AuditChain::of($kind)), $this->hasher);
            $this->entries->append($entry);
            $entries[] = $entry;
        }

        return $entries;
    }

    private function entry(int $minute, AuditKind $kind = AuditKind::Action): AuditEntry
    {
        return AuditEntry::of(
            new AuditedAction('round.changed', 'round', Uuid::v7(), ['startsAt' => ['old' => '22:00', 'new' => '23:00']], $kind),
            Uuid::v7(),
            'Anna H.',
            Channel::Web,
            new DateTimeImmutable('2026-11-15T12:00:00+00:00')->modify(\sprintf('+%d minutes', $minute)),
        );
    }

    private function handler(?FakeAuthorization $authorization = null): VerifyAuditChainHandler
    {
        return new VerifyAuditChainHandler($this->entries, $this->hasher, $authorization ?? FakeAuthorization::granting(), new ImmediateTransaction());
    }
}
