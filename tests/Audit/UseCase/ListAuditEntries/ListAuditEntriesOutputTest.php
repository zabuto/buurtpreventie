<?php

declare(strict_types=1);

namespace App\Tests\Audit\UseCase\ListAuditEntries;

use App\Audit\UseCase\ListAuditEntries\ListAuditEntriesOutput;
use ArrayObject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ListAuditEntriesOutputTest extends TestCase
{
    private const array ENTRY = [
        'occurredAt' => '2026-11-14T13:00:00+01:00',
        'action' => 'member.changed',
        'actor' => 'member',
        'actorId' => '0193a3c0-0000-7000-8000-000000000001',
        'actorName' => 'Jan B.',
        'subjectType' => 'member',
        'subjectId' => '0193a3c0-0000-7000-8000-000000000002',
        'channel' => 'web',
    ];

    #[Test]
    public function it_writes_a_header_and_one_line_per_entry_in_a_fixed_order(): void
    {
        $csv = self::csv(new ListAuditEntriesOutput([self::entry()], null));

        $this->assertSame(
            "occurredAt,action,actor,actorId,actorName,subjectType,subjectId,channel,changes\n"
                . '2026-11-14T13:00:00+01:00,member.changed,member,0193a3c0-0000-7000-8000-000000000001,"Jan B.",member,'
                . "0193a3c0-0000-7000-8000-000000000002,web,\"{\"\"certified\"\":{\"\"old\"\":false,\"\"new\"\":true}}\"\n",
            $csv,
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function formulas(): iterable
    {
        yield 'equals' => ['=HYPERLINK("http://example.org")'];
        yield 'plus' => ['+1'];
        yield 'minus' => ['-1'];
        yield 'at' => ['@SUM(A1)'];
        yield 'tab' => ["\t=1"];
        yield 'carriage return' => ["\r=1"];
    }

    /**
     * A display name is typed by a member, and a spreadsheet would run it as a formula.
     */
    #[DataProvider('formulas')]
    #[Test]
    public function it_neutralises_a_cell_that_a_spreadsheet_would_read_as_a_formula(string $name): void
    {
        $csv = self::csv(new ListAuditEntriesOutput([self::entry($name)], null));

        $line = \str_getcsv(\explode("\n", $csv, 3)[1], escape: '');
        $this->assertSame("'" . $name, $line[4] ?? null);
    }

    /**
     * A spreadsheet set to Dutch splits a line on the semicolon, whatever quotes the commas ask for.
     */
    #[Test]
    public function it_neutralises_a_formula_after_a_semicolon_or_line_break_inside_a_cell(): void
    {
        $csv = self::csv(new ListAuditEntriesOutput([self::entry("Jan;=1+1;x\n@SUM(A1)\r+1")], null));

        $this->assertStringContainsString("Jan;'=1+1;x\n'@SUM(A1)\r'+1", $csv);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function formulasBehindSpacesAndQuotes(): iterable
    {
        yield 'a space at the start' => [' =1+1', "' =1+1"];
        yield 'a space after a semicolon' => ['x; =1+1', "x;' =1+1"];
        yield 'a non-breaking space after a semicolon' => ["x;\u{A0}=1+1", "x;'\u{A0}=1+1"];
        yield 'an empty quoted part after a semicolon' => ['x;"=1+1', "x;'\"\"=1+1"];
        yield 'spaces and quotes after a line break' => ["x\n \" @SUM(A1)", "x\n' \"\" @SUM(A1)"];
        yield 'a word between the space and the sign' => ['x; a=1', 'x; a=1'];
    }

    /**
     * A spreadsheet skips spaces and an empty quoted part before it reads a formula.
     */
    #[DataProvider('formulasBehindSpacesAndQuotes')]
    #[Test]
    public function it_neutralises_a_formula_behind_spaces_and_quotes(string $name, string $written): void
    {
        $csv = self::csv(new ListAuditEntriesOutput([self::entry($name)], null));

        $this->assertStringContainsString($written, $csv);
    }

    /**
     * @return array{
     *     occurredAt: string,
     *     action: string,
     *     actor: string,
     *     actorId: string,
     *     actorName: string,
     *     subjectType: string,
     *     subjectId: string,
     *     channel: string,
     *     changes: ArrayObject<string, array{old: scalar|null, new: scalar|null}>,
     * }
     */
    private static function entry(string $actorName = 'Jan B.'): array
    {
        /** @var ArrayObject<string, array{old: scalar|null, new: scalar|null}> $changes */
        $changes = new ArrayObject(['certified' => ['old' => false, 'new' => true]]);

        return [...self::ENTRY, 'actorName' => $actorName, 'changes' => $changes];
    }

    private static function csv(ListAuditEntriesOutput $output): string
    {
        $file = \fopen('php://memory', 'r+');
        self::assertNotFalse($file);
        $output->writeCsv($file);
        \rewind($file);

        return (string) \stream_get_contents($file);
    }
}
