<?php

declare(strict_types=1);

namespace App\Tests\Release;

use PharData;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveIteratorIterator;
use SplFileInfo;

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

        self::assertSame(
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

        self::assertSame([], $shipped);
    }

    /**
     * The app serves the built description; the bundle that builds it is a development dependency.
     */
    #[Test]
    public function the_release_holds_the_api_description_without_what_builds_it(): void
    {
        $paths = self::archivedPaths();

        self::assertContains('src/Maintenance/Infrastructure/ApiDescription/openapi.json', $paths);
        self::assertNotContains('config/packages/nelmio_api_doc.yaml', $paths);
    }

    /**
     * Shared hosting may refuse to follow a link, so the release carries the frontend itself and not the link that
     * serves it during development.
     */
    #[Test]
    public function the_release_holds_the_frontend_without_the_link_to_it(): void
    {
        $paths = self::archivedPaths();

        self::assertContains('frontend/index.html', $paths);
        self::assertContains('frontend/.htaccess', $paths);
        self::assertNotContains('public/app', $paths);
    }

    #[Test]
    public function the_release_holds_the_entry_points_of_the_app(): void
    {
        $paths = self::archivedPaths();

        foreach (['bin/console', 'index.php', '.htaccess', 'public/index.php', 'public/.htaccess', 'src/Kernel.php', 'config/bundles.php'] as $entryPoint) {
            self::assertContains($entryPoint, $paths, \sprintf('The release lacks %s.', $entryPoint));
        }
    }

    /**
     * @return list<string> every file in the archive, relative to the project root
     */
    private static function archivedPaths(): array
    {
        if (null !== self::$paths) {
            return self::$paths;
        }

        $archive = \sys_get_temp_dir() . '/release-archive-' . \bin2hex(\random_bytes(6)) . '.tar';
        try {
            self::runGitArchive($archive);
            $tar = new PharData($archive);
            $prefix = 'phar://' . $tar->getPath() . '/';
            $paths = [];
            /** @var SplFileInfo $file */
            foreach (new RecursiveIteratorIterator($tar) as $file) {
                $paths[] = \substr($file->getPathname(), \strlen($prefix));
            }
        } finally {
            if (\is_file($archive)) {
                \unlink($archive);
            }
        }

        return self::$paths = $paths;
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
