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
 * An update of Dependabot merges without anyone reading it, so the step that turns that on has to stop at whatever it
 * cannot judge. A `gh` of the test takes the place of the real one: it answers with the lock files of the test and
 * notes every other call.
 *
 * @phpstan-type Package array{name: string, version: string, source?: array{reference: string}, 'published-time'?: string}
 */
#[Group('integration')]
final class DependabotAutomergeTest extends TestCase
{
    private const string MINOR = 'version-update:semver-minor';
    private const string PATCH = 'version-update:semver-patch';
    private const string NAMED = '[{"dependencyName":"acme/named","prevVersion":"1.2.0"}]';
    private const array BEFORE = [['name' => 'acme/named', 'version' => '1.2.0'], ['name' => 'acme/indirect', 'version' => '3.0.0']];
    private const array AFTER = [['name' => 'acme/named', 'version' => '1.2.1'], ['name' => 'acme/indirect', 'version' => '3.0.0']];
    private const string GH = <<<'SH'
        #!/bin/sh
        case "$*" in
            *compare/base...head*) echo fork ;;
            *composer.lock?ref=fork) cat "$FOLDER/before.json" ;;
            *composer.lock?ref=head) cat "$FOLDER/after.json" ;;
            *autoMergeRequest*) echo "$AUTO_MERGE" ;;
            *) echo "$@" >> "$FOLDER/called" ;;
        esac
        SH;

    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        $this->folder = \sys_get_temp_dir() . '/dependabot-automerge-' . \bin2hex(\random_bytes(6));
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->folder . '/gh', self::GH);
        $filesystem->chmod($this->folder . '/gh', 0o755);
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->folder);
    }

    /**
     * @return iterable<string, array{updateType: string, dependencies: string, merges: bool}>
     */
    public static function updates(): iterable
    {
        yield 'a minor update from 1.0 on' => ['updateType' => self::MINOR, 'dependencies' => self::NAMED, 'merges' => true];
        yield 'a patch update below 1.0' => [
            'updateType' => self::PATCH,
            'dependencies' => '[{"dependencyName":"acme/named","prevVersion":"0.4.1"}]',
            'merges' => true,
        ];
        yield 'a minor update below 1.0' => [
            'updateType' => self::MINOR,
            'dependencies' => '[{"dependencyName":"acme/named","prevVersion":"0.4.1"}]',
            'merges' => false,
        ];
        yield 'a group with one below 1.0' => [
            'updateType' => self::MINOR,
            'dependencies' => '[{"dependencyName":"acme/named","prevVersion":"1.2.0"},{"dependencyName":"acme/other","prevVersion":"v0.4.1"}]',
            'merges' => false,
        ];
        yield 'dependencies that are no JSON' => ['updateType' => self::MINOR, 'dependencies' => '[{"prevVersion":', 'merges' => false];
        yield 'dependencies of another shape' => [
            'updateType' => self::MINOR,
            'dependencies' => '[{"dependencyName":"acme/named","prevVersion":4}]',
            'merges' => false,
        ];
        yield 'a version that is missing' => ['updateType' => self::MINOR, 'dependencies' => '[{"dependencyName":"acme/named"}]', 'merges' => false];
        yield 'an empty version' => [
            'updateType' => self::MINOR,
            'dependencies' => '[{"dependencyName":"acme/named","prevVersion":""}]',
            'merges' => false,
        ];
        yield 'an empty list' => ['updateType' => self::MINOR, 'dependencies' => '[]', 'merges' => false];
        yield 'no dependencies' => ['updateType' => self::MINOR, 'dependencies' => '', 'merges' => false];
        yield 'a patch update without dependencies' => ['updateType' => self::PATCH, 'dependencies' => '', 'merges' => false];
    }

    #[DataProvider('updates')]
    #[Test]
    public function it_merges_only_an_update_it_can_judge(string $updateType, string $dependencies, bool $merges): void
    {
        $this->writeLockFiles(self::lock(self::BEFORE), self::lock(self::AFTER));

        $calls = $this->calls($updateType, $dependencies);

        self::assertSame($merges ? ['pr merge --auto --squash --match-head-commit head https://example.org/pull/1'] : [], $calls);
    }

    /**
     * @return iterable<string, array{before: string, after: string, merges: bool}>
     */
    public static function lockFiles(): iterable
    {
        $before = self::lock(self::BEFORE);
        yield 'only the named package' => ['before' => $before, 'after' => self::lock(self::AFTER), 'merges' => true];
        yield 'no package, as for an action or an image' => ['before' => $before, 'after' => $before, 'merges' => true];
        yield 'another package with another time of publication only' => [
            'before' => $before,
            'after' => self::lock([
                ['name' => 'acme/named', 'version' => '1.2.1'],
                ['name' => 'acme/indirect', 'version' => '3.0.0', 'published-time' => '2026-12-01'],
            ]),
            'merges' => true,
        ];
        yield 'another package in another version' => [
            'before' => $before,
            'after' => self::lock([['name' => 'acme/named', 'version' => '1.2.1'], ['name' => 'acme/indirect', 'version' => '3.0.1']]),
            'merges' => false,
        ];
        yield 'another package from another commit' => [
            'before' => $before,
            'after' => self::lock([
                ['name' => 'acme/named', 'version' => '1.2.1'],
                ['name' => 'acme/indirect', 'version' => '3.0.0', 'source' => ['reference' => 'f00']],
            ]),
            'merges' => false,
        ];
        yield 'a package that is added' => [
            'before' => $before,
            'after' => self::lock([...self::AFTER, ['name' => 'acme/added', 'version' => '1.0.0']]),
            'merges' => false,
        ];
        yield 'a package that is removed' => [
            'before' => $before,
            'after' => self::lock([['name' => 'acme/named', 'version' => '1.2.1']]),
            'merges' => false,
        ];
        yield 'another development package' => [
            'before' => self::lock(self::BEFORE, [['name' => 'acme/tool', 'version' => '2.0.0']]),
            'after' => self::lock(self::AFTER, [['name' => 'acme/tool', 'version' => '2.0.1']]),
            'merges' => false,
        ];
        yield 'a development package that ships' => [
            'before' => self::lock(self::BEFORE, [['name' => 'acme/tool', 'version' => '2.0.0']]),
            'after' => self::lock([...self::AFTER, ['name' => 'acme/tool', 'version' => '2.0.0']]),
            'merges' => false,
        ];
        yield 'a lock file that is empty' => ['before' => '', 'after' => self::lock(self::AFTER), 'merges' => false];
        yield 'a lock file that is no JSON' => ['before' => $before, 'after' => '{"packages":', 'merges' => false];
        yield 'a lock file without packages' => ['before' => $before, 'after' => '{}', 'merges' => false];
    }

    #[DataProvider('lockFiles')]
    #[Test]
    public function it_merges_only_when_no_other_package_changes(string $before, string $after, bool $merges): void
    {
        $this->writeLockFiles($before, $after);

        $calls = $this->calls(self::PATCH, self::NAMED);

        self::assertSame($merges ? ['pr merge --auto --squash --match-head-commit head https://example.org/pull/1'] : [], $calls);
    }

    #[Test]
    public function it_leaves_an_update_for_review_when_a_lock_file_cannot_be_fetched(): void
    {
        new Filesystem()->dumpFile($this->folder . '/after.json', self::lock(self::AFTER));

        self::assertSame([], $this->calls(self::PATCH, self::NAMED));
    }

    /**
     * Dependabot pushes a newer update to the same pull request, where GitHub keeps automatic merging on.
     */
    #[Test]
    public function it_turns_automatic_merging_off_when_a_later_push_changes_another_package(): void
    {
        $this->writeLockFiles(self::lock(self::BEFORE), self::lock([...self::AFTER, ['name' => 'acme/added', 'version' => '1.0.0']]));

        $calls = $this->calls(self::PATCH, self::NAMED, mergesAlready: true);

        self::assertSame(['pr merge --disable-auto https://example.org/pull/1'], $calls);
    }

    private function writeLockFiles(string $before, string $after): void
    {
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->folder . '/before.json', $before);
        $filesystem->dumpFile($this->folder . '/after.json', $after);
    }

    /**
     * @return list<string> what the step asked of the pull request
     */
    private function calls(string $updateType, string $dependencies, bool $mergesAlready = false): array
    {
        $steps = CiWorkflow::steps(CiWorkflow::jobs('dependabot-automerge.yml')['automerge'] ?? []);
        $exitCode = CiWorkflow::run($steps[\count($steps) - 1] ?? [], [
            'PATH' => $this->folder . ':' . \getenv('PATH'),
            'FOLDER' => $this->folder,
            'AUTO_MERGE' => $mergesAlready ? 'true' : 'false',
            'UPDATE_TYPE' => $updateType,
            'DEPENDENCIES' => $dependencies,
            'PR_URL' => 'https://example.org/pull/1',
            'BASE_SHA' => 'base',
            'HEAD_SHA' => 'head',
            'GITHUB_REPOSITORY' => 'acme/app',
        ]);
        self::assertSame(0, $exitCode);

        $called = $this->folder . '/called';

        return \is_file($called) ? \explode("\n", \trim((string) \file_get_contents($called))) : [];
    }

    /**
     * @param list<Package> $packages
     * @param list<Package> $devPackages
     */
    private static function lock(array $packages, array $devPackages = []): string
    {
        return \json_encode(['packages' => $packages, 'packages-dev' => $devPackages], \JSON_THROW_ON_ERROR);
    }
}
