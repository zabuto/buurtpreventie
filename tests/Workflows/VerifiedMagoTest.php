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
 * `vendor/bin/mago` downloads its binary on first use and does not check who built it, but it runs one that is already
 * in place. A `gh` of the test takes the place of the real one: it hands out an archive and accepts it or not.
 */
#[Group('integration')]
final class VerifiedMagoTest extends TestCase
{
    private const string GH = <<<'SH'
        #!/bin/sh
        echo "$@" >> "$FOLDER/called"
        case "$1 $2" in
            'release download')
                mkdir -p "$FOLDER/build/$ARCHIVED_AS" "$RUNNER_TEMP/mago"
                echo binary > "$FOLDER/build/$ARCHIVED_AS/mago"
                chmod +x "$FOLDER/build/$ARCHIVED_AS/mago"
                tar -czf "$RUNNER_TEMP/mago/mago-1.2.3-x86_64-unknown-linux-gnu.tar.gz" -C "$FOLDER/build" "$ARCHIVED_AS"
                ;;
            'attestation verify') exit "$VERIFIED" ;;
        esac
        SH;
    private const string LOCK =
        '{"packages":[],"packages-dev":[{"name":"acme/tool","version":"9.9.9","source":{"reference":"bad"}},'
            . '{"name":"carthage-software/mago","version":"1.2.3","source":{"reference":"c0ffee"}}]}';
    private const string BINARY = '/vendor/carthage-software/mago/composer/bin/1.2.3/mago-1.2.3-x86_64-unknown-linux-gnu/mago';

    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        $this->folder = \sys_get_temp_dir() . '/verified-mago-' . \bin2hex(\random_bytes(6));
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->folder . '/gh', self::GH);
        $filesystem->chmod($this->folder . '/gh', 0o755);
        $filesystem->dumpFile($this->folder . '/composer.lock', self::LOCK);
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->folder);
    }

    #[Test]
    public function the_binary_is_in_place_once_its_attestation_names_the_locked_version_and_commit(): void
    {
        $exitCode = $this->runStep();

        $this->assertSame(0, $exitCode);
        $this->assertFileExists($this->folder . self::BINARY);
        $this->assertStringContainsString(
            '--repo carthage-software/mago'
                . ' --cert-identity https://github.com/carthage-software/mago/.github/workflows/cd.yml@refs/tags/1.2.3'
                . ' --source-digest c0ffee --deny-self-hosted-runners',
            (string) \file_get_contents($this->folder . '/called'),
        );
    }

    #[Test]
    public function a_binary_without_a_valid_attestation_fails_the_job_and_is_not_put_in_place(): void
    {
        $exitCode = $this->runStep(verified: '1');

        $this->assertNotSame(0, $exitCode);
        $this->assertFileDoesNotExist($this->folder . self::BINARY);
    }

    /**
     * Mago would then download a binary of its own.
     */
    #[Test]
    public function a_binary_in_another_place_than_mago_looks_fails_the_job(): void
    {
        $this->assertNotSame(0, $this->runStep(archivedAs: 'mago-linux'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unusableLocks(): iterable
    {
        yield 'without Mago' => ['{"packages":[],"packages-dev":[]}'];
        yield 'without the commit of Mago' => ['{"packages":[],"packages-dev":[{"name":"carthage-software/mago","version":"1.2.3"}]}'];
    }

    #[DataProvider('unusableLocks')]
    #[Test]
    public function a_lock_file_that_does_not_name_the_version_and_commit_fails_the_job(string $lock): void
    {
        new Filesystem()->dumpFile($this->folder . '/composer.lock', $lock);

        $exitCode = $this->runStep();

        $this->assertNotSame(0, $exitCode);
        $this->assertFileDoesNotExist($this->folder . '/called');
    }

    #[Test]
    public function the_check_runs_after_the_installation_and_before_mago_does(): void
    {
        $names = \array_filter(\array_column(CiWorkflow::steps(CiWorkflow::jobs()['checks'] ?? []), 'name'), \is_string(...));

        $order = \array_values(\array_intersect($names, ['Install dependencies', 'Download and verify Mago', 'Run all checks']));

        $this->assertSame(['Install dependencies', 'Download and verify Mago', 'Run all checks'], $order);
    }

    private function runStep(string $verified = '0', string $archivedAs = 'mago-1.2.3-x86_64-unknown-linux-gnu'): int
    {
        $steps = \array_column(CiWorkflow::steps(CiWorkflow::jobs()['checks'] ?? []), null, 'name');

        return CiWorkflow::run(
            $steps['Download and verify Mago'] ?? [],
            [
                'PATH' => $this->folder . ':' . \getenv('PATH'),
                'FOLDER' => $this->folder,
                'RUNNER_TEMP' => $this->folder . '/temp',
                'VERIFIED' => $verified,
                'ARCHIVED_AS' => $archivedAs,
            ],
            $this->folder,
        );
    }
}
