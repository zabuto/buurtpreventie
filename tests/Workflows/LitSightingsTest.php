<?php

declare(strict_types=1);

namespace App\Tests\Workflows;

use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The cooldown of a Lit release starts with an issue of its own, which the weekly job opens. A `php` and a `gh` of the
 * test take the place of the real ones; the latter keeps the title of each issue.
 */
#[Group('integration')]
final class LitSightingsTest extends TestCase
{
    private const string GH = <<<'SH'
        #!/bin/sh
        cat > /dev/null
        while [ "$1" != --title ]; do shift; done
        printf '%s\n' "$2" >> "$FOLDER/titles"
        SH;

    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        $this->folder = \sys_get_temp_dir() . '/lit-sightings-' . \bin2hex(\random_bytes(6));
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->folder . '/gh', self::GH);
        $filesystem->chmod($this->folder . '/gh', 0o755);
        $filesystem->dumpFile($this->folder . '/titles', '');
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->folder);
    }

    #[Test]
    public function the_weekly_job_opens_an_issue_for_each_release_nobody_recorded(): void
    {
        $titles = \sprintf("Lit 3.4.0 at %s\nLit 4.0.0 at %s\n", \str_repeat('a', 40), \str_repeat('b', 40));

        $exitCode = $this->record(\sprintf("printf '%%s' '%s'", $titles));

        $this->assertSame(0, $exitCode);
        $this->assertStringEqualsFile($this->folder . '/titles', $titles);
    }

    #[Test]
    public function the_weekly_job_opens_no_issue_without_such_a_release(): void
    {
        $exitCode = $this->record('exit 0');

        $this->assertSame(0, $exitCode);
        $this->assertStringEqualsFile($this->folder . '/titles', '');
    }

    #[Test]
    public function the_weekly_job_fails_when_the_releases_cannot_be_read(): void
    {
        $exitCode = $this->record('exit 1');

        $this->assertSame(1, $exitCode);
        $this->assertStringEqualsFile($this->folder . '/titles', '');
    }

    private function record(string $php): int
    {
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->folder . '/php', "#!/bin/sh\n" . $php . "\n");
        $filesystem->chmod($this->folder . '/php', 0o755);
        $steps = CiWorkflow::steps(CiWorkflow::jobs('weekly.yml')['vendored'] ?? []);

        return CiWorkflow::run(
            $steps[\count($steps) - 1] ?? [],
            ['PATH' => $this->folder . ':' . \getenv('PATH'), 'FOLDER' => $this->folder],
            $this->folder,
        );
    }
}
