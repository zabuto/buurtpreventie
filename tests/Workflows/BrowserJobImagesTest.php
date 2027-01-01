<?php

declare(strict_types=1);

namespace App\Tests\Workflows;

use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The browser job runs on the images of development. Dependabot updates Mailpit in compose.yaml and does not read the
 * commands in ci.yml, so a version named there would stay behind; the job asks compose.yaml for it.
 */
#[Group('integration')]
final class BrowserJobImagesTest extends TestCase
{
    /** Stands in for docker: it names an image after its service and writes down every container it is told to run. */
    private const string DOCKER = <<<'BASH'
        #!/usr/bin/env bash
        case "$1" in
            compose) echo "image-of-${*: -1}" ;;
            run) echo "$*" >> "$DOCKER_LOG" ;;
            logs) echo 'Listening on ws://0.0.0.0:3000/' ;;
        esac
        BASH;

    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        $this->folder = \sys_get_temp_dir() . '/browser-job-' . \bin2hex(\random_bytes(6));
        \mkdir($this->folder);
        \file_put_contents($this->folder . '/docker', self::DOCKER);
        \chmod($this->folder . '/docker', 0o755);
    }

    #[Override]
    protected function tearDown(): void
    {
        foreach (['docker', 'log'] as $file) {
            if (!\is_file($this->folder . '/' . $file)) {
                continue;
            }

            \unlink($this->folder . '/' . $file);
        }
        \rmdir($this->folder);
    }

    #[Test]
    public function it_starts_mailpit_in_the_version_of_compose_yaml(): void
    {
        $containers = $this->startedContainers();

        $this->assertMatchesRegularExpression('/ --name mailer .*\bimage-of-mailer$/m', $containers);
    }

    /**
     * The job names the line twice, for the image and for Doctrine, and compose.yaml names it for development.
     */
    #[Test]
    public function it_starts_the_database_line_of_compose_yaml(): void
    {
        $containers = $this->startedContainers();

        $this->assertSame(1, \preg_match('/ --name database .* mariadb:(\d+\.\d+) /', $containers, $match));
        $line = $match[1];
        $this->assertStringContainsString(
            \sprintf('image: mariadb:${MARIADB_VERSION:-%s}', $line),
            (string) \file_get_contents(__DIR__ . '/../../compose.yaml'),
        );
        $environment = self::browserJob()['env'] ?? null;
        $this->assertIsArray($environment);
        $databaseUrl = $environment['DATABASE_URL'] ?? null;
        $this->assertIsString($databaseUrl);
        $this->assertStringEndsWith(\sprintf('serverVersion=%s.0-MariaDB', $line), $databaseUrl);
    }

    /**
     * Every request that changes something waits for the disk of the database, and the disk of a runner can stall for
     * longer than a test waits.
     */
    #[Test]
    public function it_keeps_the_data_of_the_database_in_memory(): void
    {
        $containers = $this->startedContainers();

        $this->assertMatchesRegularExpression('~ --name database .*--tmpfs /var/lib/mysql\b.* mariadb:~', $containers);
    }

    /**
     * Playwright refuses a browser server of another version, so an update of the package has to bring its own image.
     */
    #[Test]
    public function it_starts_webkit_in_the_version_of_the_installed_playwright(): void
    {
        $lock = \json_decode((string) \file_get_contents(__DIR__ . '/../browser/package-lock.json'), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertIsArray($lock);
        $this->assertIsArray($lock['packages']);
        $package = $lock['packages']['node_modules/@playwright/test'] ?? null;
        $this->assertIsArray($package);
        $this->assertIsString($package['version']);

        $containers = $this->startedContainers('Start WebKit');

        $this->assertStringContainsString(\sprintf(' mcr.microsoft.com/playwright:v%s-noble ', $package['version']), $containers);
    }

    /**
     * @return string the arguments of every `docker run` of the step, one container per line
     */
    private function startedContainers(string $name = 'Start the database and Mailpit'): string
    {
        $step = \array_find(
            CiWorkflow::steps(self::browserJob()),
            static fn(array $step): bool => $name === ($step['name'] ?? null),
        );
        $this->assertNotNull($step);

        $exitCode = CiWorkflow::run($step, [
            'PATH' => $this->folder . ':' . \getenv('PATH'),
            'DOCKER_LOG' => $this->folder . '/log',
        ]);
        $this->assertSame(0, $exitCode);

        return (string) \file_get_contents($this->folder . '/log');
    }

    /**
     * @return array<mixed>
     */
    private static function browserJob(): array
    {
        return CiWorkflow::jobs()['browser'] ?? [];
    }
}
