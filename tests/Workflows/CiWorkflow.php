<?php

declare(strict_types=1);

namespace App\Tests\Workflows;

use PHPUnit\Framework\Assert;
use Symfony\Component\Yaml\Yaml;

/**
 * The jobs of a workflow, and a way to run the script of a step outside GitHub.
 */
final readonly class CiWorkflow
{
    /**
     * @return array<array<mixed>> the jobs by their key
     */
    public static function jobs(string $file = 'ci.yml'): array
    {
        $workflow = Yaml::parseFile(__DIR__ . '/../../.github/workflows/' . $file);
        Assert::assertIsArray($workflow);
        $jobs = $workflow['jobs'] ?? null;
        Assert::assertIsArray($jobs);
        Assert::assertContainsOnlyArray($jobs);

        return $jobs;
    }

    /**
     * @param array<mixed> $job
     *
     * @return array<array<mixed>>
     */
    public static function steps(array $job): array
    {
        $steps = $job['steps'] ?? null;
        Assert::assertIsArray($steps);
        Assert::assertContainsOnlyArray($steps);

        return $steps;
    }

    /**
     * Runs the script of a step with the options GitHub gives `shell: bash`, from the root of the repository unless a
     * folder is given.
     *
     * @param array<mixed> $step
     * @param array<string, string> $environment
     */
    public static function run(array $step, array $environment, ?string $folder = null): int
    {
        $script = $step['run'] ?? null;
        Assert::assertIsString($script);

        $pipes = [];
        $process = \proc_open(
            ['bash', '--noprofile', '--norc', '-eo', 'pipefail', '-c', $script],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            cwd: ($folder ?? \dirname(__DIR__, 2)) . '/',
            env_vars: [...['PATH' => (string) \getenv('PATH')], ...$environment],
        );
        Assert::assertIsResource($process, 'bash could not be started.');

        return \proc_close($process);
    }
}
