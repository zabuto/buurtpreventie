<?php

declare(strict_types=1);

namespace App\Tests\Workflows;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The Ubuntu package servers hang now and then, which holds up the browser tests in WebKit and with them every merge.
 */
#[Group('integration')]
final class WebKitPackagesTest extends TestCase
{
    /** Stands in for sudo: notes each installation and lets the first ones fail. */
    private const string SUDO = <<<'SH'
        #!/bin/sh
        case "$*" in
            *install-deps*)
                echo installation >> "$INSTALLATIONS"
                [ "$(wc -l < "$INSTALLATIONS")" -gt "$FAILURES" ]
                ;;
        esac
        SH;

    private string $folder;

    protected function setUp(): void
    {
        $this->folder = \sys_get_temp_dir() . '/webkit-packages-' . \bin2hex(\random_bytes(6));
        $files = new Filesystem();
        $files->dumpFile($this->folder . '/sudo', self::SUDO);
        $files->chmod($this->folder . '/sudo', 0o700);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->folder);
    }

    #[Test]
    #[DataProvider('failures')]
    public function it_tries_the_installation_at_most_three_times(int $failures, int $installations, bool $passes): void
    {
        $exitCode = CiWorkflow::run(self::installation(), [
            'PATH' => $this->folder . ':' . \getenv('PATH'),
            'INSTALLATIONS' => $this->folder . '/installations',
            'FAILURES' => (string) $failures,
        ]);

        self::assertSame($passes, 0 === $exitCode);
        self::assertCount($installations, (array) \file($this->folder . '/installations'));
    }

    /**
     * @return iterable<string, array{failures: int, installations: int, passes: bool}>
     */
    public static function failures(): iterable
    {
        yield 'the server answers' => ['failures' => 0, 'installations' => 1, 'passes' => true];
        yield 'the server hangs twice' => ['failures' => 2, 'installations' => 3, 'passes' => true];
        yield 'the server keeps hanging' => ['failures' => 3, 'installations' => 3, 'passes' => false];
    }

    /**
     * @return array<mixed>
     */
    private static function installation(): array
    {
        $steps = CiWorkflow::steps(CiWorkflow::jobs()['browser'] ?? []);
        $step = \array_find($steps, static fn(array $step): bool => 'Install the system packages of WebKit' === ($step['name'] ?? null));
        self::assertNotNull($step);

        return $step;
    }
}
