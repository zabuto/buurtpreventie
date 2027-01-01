<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Every test puts the variables of the run back, so the tests after it keep using the folder of this run.
 */
#[Group('integration')]
final class RunFolderTest extends TestCase
{
    private const array VARIABLES = ['STATE_DIR', 'UPLOAD_DIR'];

    /** @var array<string, string> */
    private array $original = [];

    private RunFolder $folder;

    #[Override]
    protected function setUp(): void
    {
        foreach (self::VARIABLES as $variable) {
            $this->original[$variable] = (string) \getenv($variable);
        }
        $this->folder = RunFolder::create();
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->folder->remove();
        foreach ($this->original as $variable => $value) {
            $_SERVER[$variable] = $value;
            $_ENV[$variable] = $value;
            \putenv($variable . '=' . $value);
        }
    }

    #[Test]
    public function it_gives_the_run_a_folder_nobody_else_on_the_machine_opens(): void
    {
        $permissions = \fileperms($this->folder->path);

        $this->assertIsInt($permissions);
        $this->assertSame(0o700, $permissions & 0o777);
    }

    #[Test]
    public function it_points_the_app_and_the_processes_a_test_starts_at_the_folder(): void
    {
        $expected = ['STATE_DIR' => $this->folder->path . '/state', 'UPLOAD_DIR' => $this->folder->path . '/uploads'];

        $inProcess = [];
        $inServer = [];
        $inEnv = [];
        foreach (self::VARIABLES as $variable) {
            $inProcess[$variable] = \getenv($variable);
            $inServer[$variable] = $_SERVER[$variable] ?? null;
            $inEnv[$variable] = $_ENV[$variable] ?? null;
        }

        $this->assertSame([$expected, $expected, $expected], [$inProcess, $inServer, $inEnv]);
    }

    #[Test]
    public function it_gives_two_runs_different_folders(): void
    {
        $other = RunFolder::create();
        $other->remove();

        $this->assertNotSame($this->folder->path, $other->path);
        $this->assertDirectoryExists($this->folder->path);
    }

    #[Test]
    public function it_removes_the_folder_with_everything_the_run_left_in_it(): void
    {
        new Filesystem()->dumpFile($this->folder->path . '/state/lock/test/sf.left-behind.lock', '');

        $this->folder->remove();

        $this->assertDirectoryDoesNotExist($this->folder->path);
    }
}
