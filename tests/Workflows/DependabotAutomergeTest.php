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
 * cannot judge. A `gh` of the test takes the place of the real one and only notes that it was called.
 */
#[Group('integration')]
final class DependabotAutomergeTest extends TestCase
{
    private const string MINOR = 'version-update:semver-minor';
    private const string PATCH = 'version-update:semver-patch';

    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        $this->folder = \sys_get_temp_dir() . '/dependabot-automerge-' . \bin2hex(\random_bytes(6));
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->folder . '/gh', "#!/bin/sh\necho \"\$@\" > '" . $this->folder . "/called'\n");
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
        yield 'a minor update from 1.0 on' => ['updateType' => self::MINOR, 'dependencies' => '[{"prevVersion":"1.2.0"}]', 'merges' => true];
        yield 'a patch update below 1.0' => ['updateType' => self::PATCH, 'dependencies' => '[{"prevVersion":"0.4.1"}]', 'merges' => true];
        yield 'a minor update below 1.0' => ['updateType' => self::MINOR, 'dependencies' => '[{"prevVersion":"0.4.1"}]', 'merges' => false];
        yield 'a group with one below 1.0' => [
            'updateType' => self::MINOR,
            'dependencies' => '[{"prevVersion":"1.2.0"},{"prevVersion":"v0.4.1"}]',
            'merges' => false,
        ];
        yield 'dependencies that are no JSON' => ['updateType' => self::MINOR, 'dependencies' => '[{"prevVersion":', 'merges' => false];
        yield 'dependencies of another shape' => ['updateType' => self::MINOR, 'dependencies' => '[{"prevVersion":4}]', 'merges' => false];
        yield 'a version that is missing' => ['updateType' => self::MINOR, 'dependencies' => '[{"prevVersion":"1.2.0"},{}]', 'merges' => false];
        yield 'an empty version' => ['updateType' => self::MINOR, 'dependencies' => '[{"prevVersion":""}]', 'merges' => false];
        yield 'an empty list' => ['updateType' => self::MINOR, 'dependencies' => '[]', 'merges' => false];
        yield 'no dependencies' => ['updateType' => self::MINOR, 'dependencies' => '', 'merges' => false];
    }

    #[DataProvider('updates')]
    #[Test]
    public function it_merges_only_an_update_it_can_judge(string $updateType, string $dependencies, bool $merges): void
    {
        $steps = CiWorkflow::steps(CiWorkflow::jobs('dependabot-automerge.yml')['automerge'] ?? []);
        $step = $steps[\count($steps) - 1] ?? [];

        CiWorkflow::run($step, [
            'PATH' => $this->folder . ':' . \getenv('PATH'),
            'UPDATE_TYPE' => $updateType,
            'DEPENDENCIES' => $dependencies,
            'PR_URL' => 'https://example.org/pull/1',
        ]);

        self::assertSame($merges, \is_file($this->folder . '/called'));
    }
}
