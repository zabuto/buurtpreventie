<?php

declare(strict_types=1);

namespace App\Tests\Tools\Version;

use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Runs tools/write-version.php as Composer does, on a Git repository made for the test.
 */
#[Group('integration')]
final class WriteVersionTest extends TestCase
{
    private const string PROJECT_ROOT = __DIR__ . '/../../..';

    /** Leaves out the settings of whoever runs the tests, such as signed commits. */
    private const array GIT_ENVIRONMENT = [
        'GIT_CONFIG_GLOBAL' => '/dev/null',
        'GIT_CONFIG_SYSTEM' => '/dev/null',
        'GIT_AUTHOR_NAME' => 'Test',
        'GIT_AUTHOR_EMAIL' => 'test@example.org',
        'GIT_COMMITTER_NAME' => 'Test',
        'GIT_COMMITTER_EMAIL' => 'test@example.org',
    ];

    /** @var non-empty-string */
    private string $checkout;

    #[Override]
    protected function setUp(): void
    {
        $this->checkout = \sys_get_temp_dir() . '/write-version-' . \bin2hex(\random_bytes(6));
        \mkdir($this->checkout);
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->checkout);
    }

    #[Test]
    public function it_names_a_tagged_commit_after_its_tag(): void
    {
        $this->commit();
        $this->git('tag', 'v3.9.0');
        $this->commit();
        $this->git('tag', '--annotate', '--message=Release', 'v4.0.0');

        $this->writeVersion();

        $this->assertStringEqualsFile($this->checkout . '/VERSION', "v4.0.0\n");
    }

    /**
     * A release tag sits on the merge commit in main, which develop never gets, so the newest tag of the whole
     * repository counts and not the nearest one. As text, v4.9.0 comes after v4.10.0.
     */
    #[Test]
    public function it_names_any_other_commit_after_the_newest_release_with_its_hash(): void
    {
        $this->commit();
        $this->git('tag', 'v4.9.0');
        $this->git('switch', '--create', 'release');
        $this->commit('Release');
        $this->git('tag', 'v4.10.0');
        $this->git('switch', 'develop');
        $this->commit();
        $this->git('tag', 'vendor-update');

        $this->writeVersion();

        $this->assertStringEqualsFile($this->checkout . '/VERSION', 'v4.10.0+' . $this->shortHash() . "\n");
    }

    #[Test]
    public function it_starts_at_zero_before_the_first_release(): void
    {
        $this->commit();

        $this->writeVersion();

        $this->assertStringEqualsFile($this->checkout . '/VERSION', 'v0.0.0+' . $this->shortHash() . "\n");
    }

    /**
     * Composer runs the script on every install, also of a downloaded copy of the source.
     */
    #[Test]
    public function it_leaves_the_version_alone_outside_a_git_checkout(): void
    {
        \file_put_contents($this->checkout . '/VERSION', "v4.0.0\n");

        $this->writeVersion();

        $this->assertStringEqualsFile($this->checkout . '/VERSION', "v4.0.0\n");
    }

    /**
     * Git looks for a repository in every folder above, and would name the copy after a release of something else.
     */
    #[Test]
    public function it_leaves_the_version_alone_in_a_copy_inside_another_repository(): void
    {
        $this->commit();
        $copy = $this->checkout . '/copy';
        \mkdir($copy);

        $this->writeVersion($copy);

        $this->assertFileDoesNotExist($copy . '/VERSION');
    }

    #[Test]
    public function composer_writes_the_version_when_it_has_built_the_autoloader(): void
    {
        $this->commit();
        new Filesystem()->mirror(self::PROJECT_ROOT . '/tools', $this->checkout . '/tools');

        $this->runComposerHook();

        $this->assertStringEqualsFile($this->checkout . '/VERSION', 'v0.0.0+' . $this->shortHash() . "\n");
    }

    /**
     * The release leaves out tools/ and holds a version already; a hook that fails there would fail its composer install.
     */
    #[Test]
    public function composer_leaves_the_version_of_a_release_alone(): void
    {
        \file_put_contents($this->checkout . '/VERSION', "v4.0.0\n");

        $this->runComposerHook();

        $this->assertStringEqualsFile($this->checkout . '/VERSION', "v4.0.0\n");
    }

    private function writeVersion(?string $root = null): void
    {
        $this->execute([\PHP_BINARY, self::PROJECT_ROOT . '/tools/write-version.php', $root ?? $this->checkout]);
    }

    /**
     * Composer runs a script from the project root and reads `@php` as the PHP it runs on itself.
     */
    private function runComposerHook(): void
    {
        /** @var array{scripts: array{'post-autoload-dump': list<string>}} $composer */
        $composer = \json_decode((string) \file_get_contents(self::PROJECT_ROOT . '/composer.json'), associative: true, flags: \JSON_THROW_ON_ERROR);
        $this->assertCount(1, $composer['scripts']['post-autoload-dump']);

        $this->execute(['sh', '-c', \str_replace('@php', \escapeshellarg(\PHP_BINARY), $composer['scripts']['post-autoload-dump'][0])]);
    }

    /**
     * Two empty commits on the same parent within one second need a message of their own to get another hash.
     */
    private function commit(string $message = 'Change'): void
    {
        if (!\is_dir($this->checkout . '/.git')) {
            $this->git('init', '--initial-branch=develop');
        }

        $this->git('commit', '--allow-empty', '--message=' . $message);
    }

    /**
     * The first seven characters, as Git shortens a hash in a repository this small.
     */
    private function shortHash(): string
    {
        return \substr($this->git('rev-parse', 'HEAD'), 0, 7);
    }

    private function git(string ...$arguments): string
    {
        return $this->execute(['git', ...\array_values($arguments)]);
    }

    /**
     * @param non-empty-list<string> $command
     */
    private function execute(array $command): string
    {
        $pipes = [];
        $process = \proc_open(
            $command,
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $this->checkout,
            [...\getenv(), ...self::GIT_ENVIRONMENT],
        );
        $this->assertIsResource($process, \sprintf('%s could not be started.', $command[0]));
        $output = (string) \stream_get_contents($pipes[1]);
        $error = (string) \stream_get_contents($pipes[2]);
        \fclose($pipes[1]);
        \fclose($pipes[2]);
        $this->assertSame(0, \proc_close($process), $error);

        return $output;
    }
}
