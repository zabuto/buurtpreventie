<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Php;

use App\Shared\Infrastructure\Php\PhpRequirement;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * A process of its own per test: the check sets the status of the answer, and runs once, with the autoloader.
 */
#[Group('integration')]
final class PhpRequirementTest extends TestCase
{
    private const string AUTOLOADER = __DIR__ . '/../../../../vendor/autoload.php';

    /**
     * With display_errors on, PHP answers an uncaught exception with status 200.
     */
    #[Test]
    public function it_stops_an_outdated_version_with_an_error_status_and_names_the_version_to_install(): void
    {
        $output = self::outputOf(\sprintf(
            'try { %s::check("8.5.13"); echo "started"; } catch (RuntimeException $e) { echo http_response_code(), " ", $e->getMessage(); }',
            PhpRequirement::class,
        ));

        $this->assertSame('500 The app needs PHP 8.5.14 or later, and this is PHP 8.5.13.', $output);
    }

    #[Test]
    public function it_lets_the_first_accepted_version_start(): void
    {
        $output = self::outputOf(\sprintf('%s::check("8.5.14"); echo "started";', PhpRequirement::class));

        $this->assertSame('started', $output);
    }

    /**
     * Linux distributions add a suffix of their own to the version.
     */
    #[Test]
    public function it_accepts_a_version_with_the_suffix_of_a_distribution(): void
    {
        $this->assertSame(
            [true, false],
            [PhpRequirement::isMetBy('8.5.14-1ubuntu1'), PhpRequirement::isMetBy('8.5.13-1ubuntu1')],
        );
    }

    /**
     * Every entry point loads the autoloader first, so neither a page nor a command starts without the check.
     */
    #[Test]
    public function the_autoloader_runs_it(): void
    {
        $output = self::outputOf('echo implode("\n", get_included_files());');

        $this->assertStringContainsString('/config/php_requirement.php', $output);
    }

    private static function outputOf(string $code): string
    {
        $pipes = [];
        $process = \proc_open(
            [\PHP_BINARY, '-r', \sprintf('require %s; %s', \var_export(self::AUTOLOADER, return: true), $code)],
            [1 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process, 'PHP could not be started.');
        $output = (string) \stream_get_contents($pipes[1]);
        \fclose($pipes[1]);
        \proc_close($process);

        return $output;
    }
}
