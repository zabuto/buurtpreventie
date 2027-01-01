<?php

declare(strict_types=1);

namespace App\Tests\Release;

use Closure;
use PharData;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Dotenv\Dotenv;

/**
 * The release zip is built from `git archive`, so the export-ignore rules in .gitattributes decide what reaches a
 * server. A test, a tool or the sample data on a server is code nobody reviews as production code, and the sample data
 * empty the database. The archive comes from HEAD with the attributes of the working tree, so a rule counts before it
 * is committed.
 */
#[Group('integration')]
final class ReleaseArchiveTest extends TestCase
{
    private const string PROJECT_ROOT = __DIR__ . '/../..';

    /** @var list<string>|null */
    private static ?array $paths = null;

    /**
     * Equality, not inclusion: a new top-level file or folder ships only once it is added here on purpose.
     */
    #[Test]
    public function the_release_holds_only_the_files_the_app_runs_on(): void
    {
        $topLevel = \array_values(\array_unique(\array_map(
            static fn(string $path): string => \explode('/', $path)[0],
            self::archivedPaths(),
        )));
        \sort($topLevel);

        $this->assertSame(
            [
                '.env',
                '.htaccess',
                'CHANGELOG.md',
                'LICENSE',
                'README.md',
                'SECURITY.md',
                'bin',
                'composer.json',
                'composer.lock',
                'config',
                'frontend',
                'index.php',
                'migrations',
                'public',
                'src',
                'templates',
                'translations',
            ],
            $topLevel,
        );
    }

    #[Test]
    public function the_release_holds_no_sample_data_and_no_test_runner(): void
    {
        $shipped = \array_values(\array_filter(
            self::archivedPaths(),
            static fn(string $path): bool => \str_starts_with($path, 'src/SampleData/') || 'bin/phpunit' === $path,
        ));

        $this->assertSame([], $shipped);
    }

    /**
     * The app serves the built description; the bundle that builds it is a development dependency.
     */
    #[Test]
    public function the_release_holds_the_api_description_without_what_builds_it(): void
    {
        $paths = self::archivedPaths();

        $this->assertContains('src/Maintenance/Infrastructure/ApiDescription/openapi.json', $paths);
        $this->assertNotContains('config/packages/nelmio_api_doc.yaml', $paths);
    }

    /**
     * Shared hosting may refuse to follow a link, so the release carries the frontend itself and not the link that
     * serves it during development.
     */
    #[Test]
    public function the_release_holds_the_frontend_without_the_link_to_it(): void
    {
        $paths = self::archivedPaths();

        $this->assertContains('frontend/index.html', $paths);
        $this->assertContains('frontend/.htaccess', $paths);
        $this->assertNotContains('public/app', $paths);
    }

    #[Test]
    public function the_release_holds_the_entry_points_of_the_app(): void
    {
        $paths = self::archivedPaths();

        foreach (['bin/console', 'index.php', '.htaccess', 'public/index.php', 'public/.htaccess', 'src/Kernel.php', 'config/bundles.php'] as $entryPoint) {
            $this->assertContains($entryPoint, $paths, \sprintf('The release lacks %s.', $entryPoint));
        }
    }

    /**
     * Without APP_ENV Symfony runs in dev, which answers over plain HTTP and shows the code in an error page. A checkout
     * names no environment, so development stays on that default.
     */
    #[Test]
    public function the_release_runs_in_production_and_a_checkout_in_development(): void
    {
        $dotenv = new Dotenv();

        $release = $dotenv->parse(self::fromArchive(static fn(PharData $tar): string => (string) \file_get_contents('phar://' . $tar->getPath() . '/.env')));
        $checkout = $dotenv->parse((string) \file_get_contents(self::PROJECT_ROOT . '/.env'));

        $this->assertSame(['prod', null], [$release['APP_ENV'] ?? null, $checkout['APP_ENV'] ?? null]);
    }

    /**
     * @return list<string> every file in the archive, relative to the project root
     */
    private static function archivedPaths(): array
    {
        return self::$paths ??= self::fromArchive(static function (PharData $tar): array {
            $prefix = 'phar://' . $tar->getPath() . '/';
            $paths = [];
            /** @var SplFileInfo $file */
            foreach (new RecursiveIteratorIterator($tar) as $file) {
                $paths[] = \substr($file->getPathname(), \strlen($prefix));
            }

            return $paths;
        });
    }

    /**
     * @template T
     *
     * @param Closure(PharData): T $read
     *
     * @return T
     */
    private static function fromArchive(Closure $read): mixed
    {
        $archive = \sys_get_temp_dir() . '/release-archive-' . \bin2hex(\random_bytes(6)) . '.tar';
        try {
            self::runGitArchive($archive);

            return $read(new PharData($archive));
        } finally {
            if (\is_file($archive)) {
                \unlink($archive);
            }
        }
    }

    private static function runGitArchive(string $archive): void
    {
        $pipes = [];
        $process = \proc_open(
            ['git', 'archive', '--worktree-attributes', '--format=tar', '--output=' . $archive, 'HEAD'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            self::PROJECT_ROOT,
        );
        self::assertIsResource($process, 'git could not be started.');
        $stderr = (string) \stream_get_contents($pipes[2]);
        \fclose($pipes[1]);
        \fclose($pipes[2]);

        self::assertSame(0, \proc_close($process), \sprintf("git archive failed:\n%s", $stderr));
    }
}
