<?php

declare(strict_types=1);

namespace App\Tests\Audit\Infrastructure\Console;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\AuditEntry;
use App\Audit\Infrastructure\Console\VerifyAuditChainCommand;
use App\Audit\Infrastructure\HmacChainHasher;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainHandler;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditKind;
use App\Shared\Domain\Channel;
use App\Shared\Infrastructure\Security\RunAs;
use App\Tests\Audit\Fake\RecordingAuditEntryRepository;
use App\Tests\Audit\Fake\TamperedEntry;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\ImmediateTransaction;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Uid\Uuid;

final class VerifyAuditChainCommandTest extends TestCase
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
    public function it_reports_how_far_the_chain_holds_and_the_position_to_note_down(): void
    {
        $this->appended(2);
        $tester = $this->tester();

        $exitCode = $tester->execute([]);

        $display = $this->display($tester);
        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertStringContainsString(
            'The audit chain "actions" holds. It is intact from the first entry through entry 2 (2026-11-15T13:02:00+01:00).',
            $display,
        );
        $this->assertStringContainsString('Last position: actions 2, logins 0.', $display);
    }

    #[Test]
    public function it_fails_with_the_first_entry_that_does_not_hold_and_the_reason(): void
    {
        $entries = $this->appended(3);
        $this->entries->replace($entries[1], null);
        $tester = $this->tester();

        $exitCode = $tester->execute([]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString(
            'The audit chain "actions" breaks at entry 2: no entry holds this position. It is intact from the first entry through entry 1 (2026-11-15T13:01:00+01:00).',
            $this->display($tester),
        );
    }

    #[Test]
    public function it_names_no_intact_entry_when_the_first_one_is_missing(): void
    {
        $entries = $this->appended(2);
        $this->entries->replace($entries[0], null);
        $tester = $this->tester();

        $exitCode = $tester->execute([]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString(
            'The audit chain "actions" breaks at entry 1: no entry holds this position. No entry holds.',
            $this->display($tester),
        );
    }

    #[Test]
    public function it_names_the_chain_of_logins_when_that_one_breaks(): void
    {
        $this->appended(1);
        $logins = $this->appended(2, AuditKind::Login);
        $this->entries->replace($logins[0], null);
        $tester = $this->tester();

        $exitCode = $tester->execute([]);

        $display = $this->display($tester);
        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('The audit chain "actions" holds.', $display);
        $this->assertStringContainsString('The audit chain "logins" breaks at entry 1: no entry holds this position. No entry holds.', $display);
        $this->assertStringContainsString('Last position: actions 1, logins 2.', $display);
    }

    #[Test]
    public function it_fails_on_an_entry_in_no_chain_of_the_log(): void
    {
        $entries = $this->appended(1);
        $this->entries->add(TamperedEntry::of($entries[0], ['chain' => 'visits']));
        $tester = $this->tester();

        $exitCode = $tester->execute([]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('Entries in no chain of the audit log: 1.', $this->display($tester));
    }

    #[Test]
    public function it_says_that_an_empty_log_has_no_entries(): void
    {
        $tester = $this->tester();

        $exitCode = $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $display = $this->display($tester);
        $this->assertStringContainsString('The audit chain "actions" has no entries.', $display);
        $this->assertStringContainsString('The audit chain "logins" has no entries.', $display);
    }

    #[Test]
    public function it_counts_the_entries_whose_changed_fields_were_erased(): void
    {
        $entries = $this->appended(1);
        $entries[0]->eraseChanges();
        $tester = $this->tester();

        $tester->execute([]);

        $this->assertStringContainsString('Entries with changed fields erased with a member: 1.', $this->display($tester));
    }

    /**
     * @return list<AuditEntry>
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

    private function entry(int $minute, AuditKind $kind): AuditEntry
    {
        return AuditEntry::of(
            new AuditedAction('member.added', 'member', Uuid::v7(), ['displayName' => ['old' => null, 'new' => 'Anna H.']], $kind),
            null,
            null,
            Channel::Console,
            new DateTimeImmutable('2026-11-15T12:00:00+00:00')->modify(\sprintf('+%d minutes', $minute)),
        );
    }

    private function tester(): CommandTester
    {
        return new CommandTester(new VerifyAuditChainCommand(
            new VerifyAuditChainHandler($this->entries, $this->hasher, FakeAuthorization::granting(), new ImmediateTransaction()),
            new RunAs(new TokenStorage(), new MockClock()),
        ));
    }

    /**
     * SymfonyStyle wraps its blocks at the terminal width; one line per sentence keeps the assertions readable.
     */
    private function display(CommandTester $tester): string
    {
        return (string) \preg_replace('/\s+/', ' ', $tester->getDisplay());
    }
}
