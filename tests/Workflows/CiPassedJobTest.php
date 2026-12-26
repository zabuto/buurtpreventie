<?php

declare(strict_types=1);

namespace App\Tests\Workflows;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Branch protection requires the job "CI passed" and none of the other jobs of ci.yml by name, so a job this one does
 * not wait for can fail while the pull request merges.
 */
#[Group('integration')]
final class CiPassedJobTest extends TestCase
{
    private const string NAME = 'CI passed';

    #[Test]
    public function it_waits_for_every_other_job_of_the_workflow(): void
    {
        $others = \array_keys(\array_filter(self::jobs(), static fn(array $job): bool => self::NAME !== ($job['name'] ?? null)));

        $needs = self::ciPassed()['needs'] ?? null;

        self::assertIsArray($needs);
        self::assertEqualsCanonicalizing($others, $needs, 'Add every job of ci.yml to the needs of "CI passed".');
    }

    /**
     * Without always() GitHub skips the job once a job before it failed, and a skipped job counts as passed for a
     * required check.
     */
    #[Test]
    public function it_runs_whatever_the_other_jobs_gave(): void
    {
        self::assertSame('always()', self::ciPassed()['if'] ?? null);
    }

    /**
     * GitHub gives a failed job with continue-on-error the result "success".
     */
    #[Test]
    public function no_job_hides_its_failure(): void
    {
        $hiding = \array_keys(\array_filter(self::jobs(), static fn(array $job): bool => \array_key_exists('continue-on-error', $job)));

        self::assertSame([], $hiding);
    }

    #[Test]
    #[DataProvider('resultsOfTheOtherJobs')]
    public function it_passes_only_when_every_job_succeeded(string $results, bool $passes): void
    {
        $exitCode = self::runScript($results);

        self::assertSame($passes, 0 === $exitCode);
    }

    /**
     * @return iterable<string, array{results: string, passes: bool}>
     */
    public static function resultsOfTheOtherJobs(): iterable
    {
        yield 'every job succeeded' => ['results' => 'success success success', 'passes' => true];
        yield 'the first job failed' => ['results' => 'failure success success', 'passes' => false];
        yield 'the last job failed' => ['results' => 'success success failure', 'passes' => false];
        yield 'a job was cancelled' => ['results' => 'success cancelled success', 'passes' => false];
        yield 'a job was skipped' => ['results' => 'success skipped success', 'passes' => false];
        yield 'no results at all' => ['results' => '', 'passes' => false];
    }

    /**
     * Runs the script of the job with the options GitHub gives `shell: bash`.
     */
    private static function runScript(string $results): int
    {
        $steps = self::ciPassed()['steps'] ?? null;
        self::assertIsArray($steps);
        self::assertCount(1, $steps);
        $step = $steps[0] ?? null;
        self::assertIsArray($step);
        self::assertSame(['RESULTS' => "\${{ join(needs.*.result, ' ') }}"], $step['env'] ?? null);
        self::assertSame('bash', $step['shell'] ?? null);
        $script = $step['run'] ?? null;
        self::assertIsString($script);

        $pipes = [];
        $process = \proc_open(
            ['bash', '--noprofile', '--norc', '-eo', 'pipefail', '-c', $script],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            env_vars: ['PATH' => (string) \getenv('PATH'), 'RESULTS' => $results],
        );
        self::assertIsResource($process, 'bash could not be started.');

        return \proc_close($process);
    }

    /**
     * @return array<mixed>
     */
    private static function ciPassed(): array
    {
        $job = \array_find(self::jobs(), static fn(array $job): bool => self::NAME === ($job['name'] ?? null));
        self::assertNotNull($job, 'ci.yml has no job "CI passed", so the required check never reports and nothing merges.');

        return $job;
    }

    /**
     * @return array<array<mixed>>
     */
    private static function jobs(): array
    {
        $workflow = Yaml::parseFile(__DIR__ . '/../../.github/workflows/ci.yml');
        self::assertIsArray($workflow);
        $jobs = $workflow['jobs'] ?? null;
        self::assertIsArray($jobs);
        self::assertContainsOnlyArray($jobs);

        return $jobs;
    }
}
