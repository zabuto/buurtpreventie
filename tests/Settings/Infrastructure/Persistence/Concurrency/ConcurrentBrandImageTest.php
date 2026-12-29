<?php

declare(strict_types=1);

namespace App\Tests\Settings\Infrastructure\Persistence\Concurrency;

use App\Settings\UseCase\ChangeBrandImage\ChangeBrandImage;
use App\Shared\Domain\Role;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundRaceTestCase;
use App\Tests\Settings\Fake\TestImages;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Two uploads of the logo at the same moment, in the order RoundRaceTestCase explains. Both processes keep their images
 * in a folder of the test.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentBrandImageTest extends RoundRaceTestCase
{
    private string $uploads;

    #[Override]
    protected function setUp(): void
    {
        $this->uploads = \sys_get_temp_dir() . '/uploads-' . \bin2hex(\random_bytes(6));
        \putenv('UPLOAD_DIR=' . $this->uploads);
        parent::setUp();
    }

    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();
        \putenv('UPLOAD_DIR');
        new Filesystem()->remove($this->uploads);
    }

    /**
     * An upload that misses the one before it leaves the files of that one behind for good, and logs a change from no
     * logo at all.
     */
    #[Test]
    public function the_second_of_two_logos_uploaded_at_once_replaces_the_first(): void
    {
        $admin = $this->member(Role::Admin);
        $other = $this->member(Role::Admin);
        $first = \substr(\hash('sha256', TestImages::png(60, 30)), 0, 16);
        $second = \substr(\hash('sha256', TestImages::png(40, 20)), 0, 16);

        $this->connection->beginTransaction();
        $this->asAdmin($admin, fn() => ($this->handlers->changeBrandImage)(new ChangeBrandImage('logo', TestImages::png(60, 30))));
        $storedFirst = $this->filesOf($first);
        $outcome = $this->whileHoldingTheLock('upload-logo', $other, $other);

        $this->assertNotSame([], $storedFirst);
        $this->assertSame(
            ['done', $second, []],
            [$outcome, $this->connection->fetchOne("SELECT value FROM setting WHERE name = 'brand.logo'"), $this->filesOf($first)],
        );
        $this->assertNotSame([], $this->filesOf($second));
    }

    /**
     * @return list<string>
     */
    private function filesOf(string $version): array
    {
        $files = \glob($this->uploads . '/brand/*-' . $version . '.png');

        return false === $files ? [] : $files;
    }
}
