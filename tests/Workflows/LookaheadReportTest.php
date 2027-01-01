<?php

declare(strict_types=1);

namespace App\Tests\Workflows;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The look-ahead job runs packages nobody has reviewed yet, so another job writes the issue and gets the report as text.
 * A `gh` of the test takes the place of the real one and keeps the text of the issue.
 */
#[Group('integration')]
final class LookaheadReportTest extends TestCase
{
    private const string GH = <<<'SH'
        #!/bin/sh
        if [ "$2" = create ]; then
            while [ "$1" != --body ]; do shift; done
            printf '%s' "$2" > "$FOLDER/issue"
        fi
        SH;

    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        $this->folder = \sys_get_temp_dir() . '/lookahead-report-' . \bin2hex(\random_bytes(6));
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->folder . '/gh', self::GH);
        $filesystem->chmod($this->folder . '/gh', 0o755);
        $filesystem->copy(\dirname(__DIR__, 2) . '/.github/scripts/report-issue.sh', $this->folder . '/.github/scripts/report-issue.sh');
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->folder);
    }

    #[Test]
    public function the_job_that_runs_the_newest_packages_can_only_read(): void
    {
        $this->assertSame(['contents' => 'read'], CiWorkflow::jobs('weekly.yml')['lookahead']['permissions'] ?? null);
    }

    /**
     * GitHub gives a scheduled job write access to the cache of the default branch unless the job says otherwise, and
     * `ci.yml` installs from that cache.
     */
    #[Test]
    public function the_job_that_runs_the_newest_packages_has_no_access_to_the_cache(): void
    {
        $this->assertSame('none', CiWorkflow::jobs('weekly.yml')['lookahead']['cache-mode'] ?? null);
    }

    /**
     * @return iterable<string, array{report: string, fence: string}>
     */
    public static function reports(): iterable
    {
        yield 'plain text' => ['report' => "one\ntwo", 'fence' => '```'];
        yield 'a fence in the report' => ['report' => "one\n```\n# two", 'fence' => '````'];
        yield 'a longer fence in the report' => ['report' => "one\n`````\n```\ntwo", 'fence' => '``````'];
        yield 'text that looks like an output or a command' => ['report' => "outcome=success\nEOF\n\$(touch ran) `touch ran` \"'", 'fence' => '```'];
    }

    #[DataProvider('reports')]
    #[Test]
    public function the_issue_shows_the_whole_report_as_text(string $report, string $fence): void
    {
        new Filesystem()->dumpFile($this->folder . '/report.txt', $report . "\n");

        $issue = $this->issue($this->reportOutput());

        $this->assertSame("Run: https://example.org/acme/app/actions/runs/7\n\n{$fence}text\n{$report}\n{$fence}", \rtrim($issue));
        $this->assertFileDoesNotExist($this->folder . '/ran');
    }

    /**
     * An issue on GitHub takes 65,536 characters and an environment variable on Linux 128 KiB.
     */
    #[Test]
    public function the_issue_shows_the_end_of_a_long_report(): void
    {
        new Filesystem()->dumpFile($this->folder . '/report.txt', \str_repeat(\str_repeat('x', 1_000) . "\n", 300) . "the end\n");

        $issue = $this->issue($this->reportOutput());

        $this->assertStringEndsWith("x\nthe end\n```", \rtrim($issue));
        $this->assertLessThan(65_536, \strlen($issue));
    }

    /**
     * @return string the output `report` of the look-ahead job, as GitHub reads it from the output file
     */
    private function reportOutput(): string
    {
        $output = $this->folder . '/output';
        $steps = CiWorkflow::steps(CiWorkflow::jobs('weekly.yml')['lookahead'] ?? []);
        $this->assertSame(0, CiWorkflow::run($steps[\count($steps) - 1] ?? [], ['GITHUB_OUTPUT' => $output], $this->folder));

        $matches = [];
        $this->assertSame(1, \preg_match('/\Areport<<(\S+)\n(.*?)\n\1\n\z/s', (string) \file_get_contents($output), $matches));

        return $matches[2];
    }

    private function issue(string $report): string
    {
        $steps = CiWorkflow::steps(CiWorkflow::jobs('weekly.yml')['lookahead-report'] ?? []);
        $this->assertSame(0, CiWorkflow::run(
            $steps[\count($steps) - 1] ?? [],
            [
                'PATH' => $this->folder . ':' . \getenv('PATH'),
                'FOLDER' => $this->folder,
                'REPORT' => $report,
                'TITLE' => 'Look-ahead',
                'GITHUB_SERVER_URL' => 'https://example.org',
                'GITHUB_REPOSITORY' => 'acme/app',
                'GITHUB_RUN_ID' => '7',
            ],
            $this->folder,
        ));

        return (string) \file_get_contents($this->folder . '/issue');
    }
}
