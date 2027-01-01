<?php

declare(strict_types=1);

namespace App\Tests\Frontend;

use App\Audit\Domain\AuditEntry;
use App\Tests\Support\FrontendFiles;
use FilesystemIterator;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClassConstant;
use SplFileInfo;

/**
 * My activity shows what a member did from the audit log. An action without a line of its own reads "Something
 * changed" there, so a handler that records a new action needs a line in js/activity.js.
 */
#[Group('integration')]
final class ActivityLinesTest extends TestCase
{
    private const string SOURCE = __DIR__ . '/../../src';

    /** The system does these, so they are in the list of no member. */
    private const array OF_THE_SYSTEM = ['account.login_code_requested', 'account.login_failed', 'participation.reminded', 'round.buddy_call_sent'];

    /** Where an action reaches the audit trail through a variable, with how to find its names there. */
    private const array THROUGH_A_VARIABLE = [
        'Identity/Infrastructure/Security/LoginRecorder.php' => '/self::action\(\'([a-z_.]+)\'/',
        'Patrol/UseCase/WithdrawFromRound/WithdrawFromRoundHandler.php' => '/[?:] \'([a-z_]+\.[a-z_]+)\'(?= ?[:;])/',
    ];

    #[Test]
    public function every_action_on_the_name_of_a_member_has_a_line_of_its_own(): void
    {
        $actions = \array_values(\array_diff(self::actions(), self::OF_THE_SYSTEM));
        $names = \array_map(static fn(string $action): string => \str_replace('.', '_', $action), $actions);

        $missing = \array_values(\array_diff($names, self::lines()));

        $this->assertContains('account.logged_in', $actions);
        $this->assertContains('participation.walker_removed', $actions);
        $this->assertContains('audit.actor_name_erased', $actions);
        $this->assertSame([], $missing);
    }

    #[Test]
    public function the_actions_named_through_a_variable_are_all_looked_for(): void
    {
        $files = \array_keys(\array_filter(self::sources(), static fn(string $php): bool => 1 === \preg_match('/new AuditedAction\(\s*\$/', $php)));

        $this->assertSame(\array_keys(self::THROUGH_A_VARIABLE), $files);
    }

    /**
     * @return list<string> every action a handler records
     */
    private static function actions(): array
    {
        $sources = self::sources();
        $found = [];
        foreach ($sources as $php) {
            \preg_match_all('/(?:\baudit: |new AuditedAction\(\s*)\'([a-z_.]+)\'/', $php, $matches);
            $found = [...$found, ...$matches[1]];
            \preg_match_all('/(?:\baudit: |new AuditedAction\(\s*)AuditEntry::([A-Z_]+)/', $php, $matches);
            foreach ($matches[1] as $constant) {
                $action = new ReflectionClassConstant(AuditEntry::class, $constant)->getValue();
                self::assertIsString($action);
                $found[] = $action;
            }
        }
        foreach (self::THROUGH_A_VARIABLE as $file => $pattern) {
            \preg_match_all($pattern, $sources[$file] ?? '', $matches);
            $found = [...$found, ...$matches[1]];
        }

        return \array_values(\array_unique($found));
    }

    /**
     * @return list<string> the actions that have a line, as subject_event
     */
    private static function lines(): array
    {
        $script = FrontendFiles::withExtension('js')['js/activity.js'] ?? '';
        \preg_match('/^const LINES = \{$(.*?)^\};$/ms', $script, $table);
        \preg_match_all('/^ {4}([a-z_]+):/m', $table[1] ?? '', $names);

        return $names[1];
    }

    /**
     * @return array<string, string> the PHP files by path within src/, sorted by path
     */
    private static function sources(): array
    {
        $sources = [];
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::SOURCE, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ('php' !== $file->getExtension()) {
                continue;
            }

            $sources[\substr($file->getPathname(), \strlen(self::SOURCE) + 1)] = (string) \file_get_contents($file->getPathname());
        }
        \ksort($sources);

        return $sources;
    }
}
