<?php

declare(strict_types=1);

namespace App\Tests\Settings\Infrastructure\Version;

use App\Settings\Infrastructure\Version\FileAppVersion;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

#[Group('integration')]
final class FileAppVersionTest extends TestCase
{
    private string $file;

    #[Override]
    protected function setUp(): void
    {
        $this->file = \sys_get_temp_dir() . '/app-version-' . \bin2hex(\random_bytes(6));
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->file);
    }

    #[Test]
    public function it_gives_the_version_in_the_file_without_the_line_end(): void
    {
        \file_put_contents($this->file, "v4.0.0+74466b0\n");

        $this->assertSame('v4.0.0+74466b0', new FileAppVersion($this->file)->current());
    }

    #[Test]
    public function it_gives_unknown_without_a_file(): void
    {
        $this->assertSame('unknown', new FileAppVersion($this->file)->current());
    }

    #[Test]
    public function it_gives_unknown_for_an_empty_file(): void
    {
        \file_put_contents($this->file, "\n");

        $this->assertSame('unknown', new FileAppVersion($this->file)->current());
    }
}
