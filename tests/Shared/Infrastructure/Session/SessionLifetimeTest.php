<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Session;

use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\NativeFileSessionHandler;
use Symfony\Component\HttpFoundation\Session\Storage\NativeSessionStorage;

/**
 * PHP removes old session files by the settings of the host, and a host that cleans up with a cron job of its own does
 * so in its own folder only, not in var/sessions/. The test starts a real session with the options of the app, on a
 * folder of its own; the kernel of the tests keeps its sessions elsewhere.
 */
#[Group('integration')]
final class SessionLifetimeTest extends KernelTestCase
{
    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        $this->folder = \sys_get_temp_dir() . '/session-lifetime-' . \bin2hex(\random_bytes(6));
        new Filesystem()->mkdir($this->folder);
    }

    #[Override]
    protected function tearDown(): void
    {
        new Filesystem()->remove($this->folder);
        parent::tearDown();
    }

    #[RunInSeparateProcess]
    #[Test]
    public function a_session_that_starts_removes_the_sessions_nobody_used_for_an_hour(): void
    {
        $this->sessionLastUsed('unusedforanhour', secondsAgo: 3660);
        $this->sessionLastUsed('usedwithinthehour', secondsAgo: 3540);
        $options = self::bootKernel()->getContainer()->getParameter('session.storage.options');
        // @phpstan-ignore staticMethod.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        self::assertIsArray($options);

        new NativeSessionStorage($options, new NativeFileSessionHandler($this->folder))->start();

        self::assertFileDoesNotExist($this->folder . '/sess_unusedforanhour');
        self::assertFileExists($this->folder . '/sess_usedwithinthehour');
    }

    private function sessionLastUsed(string $id, int $secondsAgo): void
    {
        new Filesystem()->touch($this->folder . '/sess_' . $id, \time() - $secondsAgo);
    }
}
