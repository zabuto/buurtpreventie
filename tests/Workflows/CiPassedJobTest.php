<?php

declare(strict_types=1);

namespace App\Tests\Workflows;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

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
        $others = \array_keys(\array_filter(CiWorkflow::jobs(), static fn(array $job): bool => self::NAME !== ($job['name'] ?? null)));

        $needs = self::ciPassed()['needs'] ?? null;

        $this->assertIsArray($needs);
        $this->assertEqualsCanonicalizing($others, $needs, 'Add every job of ci.yml to the needs of "CI passed".');
    }

    /**
     * Without always() GitHub skips the job once a job before it failed, and a skipped job counts as passed for a
     * required check.
     */
    #[Test]
    public function it_runs_whatever_the_other_jobs_gave(): void
    {
        $this->assertSame('always()', self::ciPassed()['if'] ?? null);
    }

    /**
     * GitHub gives a failed job with continue-on-error the result "success".
     */
    #[Test]
    public function no_job_hides_its_failure(): void
    {
        $hiding = \array_keys(\array_filter(CiWorkflow::jobs(), static fn(array $job): bool => \array_key_exists('continue-on-error', $job)));

        $this->assertSame([], $hiding);
    }

    /**
     * A failed step with continue-on-error leaves its job green. Coverage is information only, so its steps may.
     */
    #[Test]
    public function only_the_steps_for_the_coverage_may_fail_unseen(): void
    {
        $hiding = [];
        foreach (CiWorkflow::jobs() as $job) {
            foreach (CiWorkflow::steps($job) as $step) {
                if (!\array_key_exists('continue-on-error', $step)) {
                    continue;
                }

                $hiding[] = $step['name'] ?? null;
            }
        }

        $this->assertSame(['Measure test coverage', 'Show the coverage in the job summary'], $hiding);
    }

    #[Test]
    #[DataProvider('resultsOfTheOtherJobs')]
    public function it_passes_only_when_every_job_succeeded(string $results, bool $passes): void
    {
        $exitCode = self::runScript($results);

        $this->assertSame($passes, 0 === $exitCode);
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

    private static function runScript(string $results): int
    {
        $steps = CiWorkflow::steps(self::ciPassed());
        self::assertCount(1, $steps);
        $step = $steps[0] ?? [];
        self::assertSame(['RESULTS' => "\${{ join(needs.*.result, ' ') }}"], $step['env'] ?? null);
        self::assertSame('bash', $step['shell'] ?? null);

        return CiWorkflow::run($step, ['RESULTS' => $results]);
    }

    /**
     * @return array<mixed>
     */
    private static function ciPassed(): array
    {
        $job = \array_find(CiWorkflow::jobs(), static fn(array $job): bool => self::NAME === ($job['name'] ?? null));
        self::assertNotNull($job, 'ci.yml has no job "CI passed", so the required check never reports and nothing merges.');

        return $job;
    }
}
