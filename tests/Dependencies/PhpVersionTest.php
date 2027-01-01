<?php

declare(strict_types=1);

namespace App\Tests\Dependencies;

use App\Shared\Infrastructure\Php\PhpRequirement;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Every release line of PHP gets its security fixes in a release of its own, so one minimum for all lines lets an old
 * release of a newer line through. Composer judges the requirement here for a given version, in a project without
 * packages. When the app starts, Composer checks the lowest version only, so the app checks the same versions itself.
 */
#[Group('integration')]
final class PhpVersionTest extends TestCase
{
    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        $this->folder = \sys_get_temp_dir() . '/php-version-' . \bin2hex(\random_bytes(6));
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->folder);
    }

    /**
     * @return iterable<string, array{version: string, accepted: bool}>
     */
    public static function versions(): iterable
    {
        yield 'the last 8.4 with a critical vulnerability' => ['version' => '8.4.28', 'accepted' => false];
        yield 'the first 8.4 without one' => ['version' => '8.4.29', 'accepted' => true];
        yield 'the first 8.5' => ['version' => '8.5.0', 'accepted' => false];
        yield 'the last 8.5 with a critical vulnerability' => ['version' => '8.5.13', 'accepted' => false];
        yield 'the first 8.5 without one' => ['version' => '8.5.14', 'accepted' => true];
        yield 'the only 8.6 with a critical vulnerability' => ['version' => '8.6.0', 'accepted' => false];
        yield 'the first 8.6 without one' => ['version' => '8.6.1', 'accepted' => true];
        yield 'a later release line' => ['version' => '8.7.0', 'accepted' => true];
    }

    #[DataProvider('versions')]
    #[Test]
    public function the_requirement_accepts_only_a_release_without_a_known_critical_vulnerability(string $version, bool $accepted): void
    {
        $php = new ComposerFiles(__DIR__ . '/../..')->requirements()['php'] ?? null;
        new Filesystem()->dumpFile(
            $this->folder . '/composer.json',
            \json_encode(
                [
                    'repositories' => [['packagist.org' => false]],
                    'require' => ['php' => $php],
                    'config' => ['platform' => ['php' => $version]],
                ],
                \JSON_THROW_ON_ERROR,
            ),
        );

        $output = $this->composerUpdate();

        $this->assertSame($accepted, !\str_contains($output, 'Your requirements could not be resolved'), $output);
        $this->assertSame($accepted, \str_contains($output, 'Nothing to modify in lock file'), $output);
    }

    #[DataProvider('versions')]
    #[Test]
    public function the_app_starts_on_the_versions_the_requirement_accepts(string $version, bool $accepted): void
    {
        $this->assertSame($accepted, PhpRequirement::isMetBy($version));
    }

    private function composerUpdate(): string
    {
        $pipes = [];
        $process = \proc_open(
            ['composer', 'update', '--dry-run', '--no-interaction', '--no-plugins', '--working-dir=' . $this->folder],
            [1 => ['file', $this->folder . '/output', 'a'], 2 => ['file', $this->folder . '/output', 'a']],
            $pipes,
        );
        $this->assertIsResource($process, 'composer could not be started.');
        \proc_close($process);

        return (string) \file_get_contents($this->folder . '/output');
    }
}
