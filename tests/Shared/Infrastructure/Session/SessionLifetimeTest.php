<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Session;

use App\Shared\Infrastructure\Session\ExpiringSessionFiles;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\StrictSessionHandler;
use Symfony\Component\HttpFoundation\Session\Storage\NativeSessionStorage;

/**
 * PHP removes old session files by the settings of the host, and a host that cleans up with a cron job of its own does
 * so in its own folder only, not in var/sessions/. The test starts a real session with the options of the app, on a
 * folder of its own; the kernel of the tests keeps its sessions elsewhere.
 */
#[Group('integration')]
final class SessionLifetimeTest extends KernelTestCase
{
    private const string SESSION = 'abcdefghijklmnopqrstuvwxyz';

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
        if (\PHP_SESSION_ACTIVE === \session_status()) {
            \session_abort();
        }
        new Filesystem()->remove($this->folder);
        parent::tearDown();
    }

    #[RunInSeparateProcess]
    #[Test]
    public function a_session_that_starts_removes_the_sessions_nobody_used_for_an_hour(): void
    {
        $this->sessionLastUsed('unusedforanhour', secondsAgo: 3660);
        $this->sessionLastUsed('usedwithinthehour', secondsAgo: 3540);

        $this->storage()->start();

        self::assertFileDoesNotExist($this->folder . '/sess_unusedforanhour');
        self::assertFileExists($this->folder . '/sess_usedwithinthehour');
    }

    /**
     * PHP opens the session of the request before it cleans up, so the clean-up alone lets an old session in once more.
     */
    #[RunInSeparateProcess]
    #[Test]
    public function a_session_nobody_used_for_an_hour_opens_as_a_new_empty_one(): void
    {
        $this->sessionLastUsed(self::SESSION, secondsAgo: 3660);

        $session = $this->sessionOfTheBrowser();

        self::assertNull($session->get('member'));
        self::assertNotSame(self::SESSION, $session->getId());
    }

    #[RunInSeparateProcess]
    #[Test]
    public function a_session_used_within_the_hour_opens_as_it_was(): void
    {
        $this->sessionLastUsed(self::SESSION, secondsAgo: 3540);

        $session = $this->sessionOfTheBrowser();

        self::assertSame(['Jan B.', self::SESSION], [$session->get('member'), $session->getId()]);
    }

    #[Test]
    public function the_app_keeps_its_sessions_in_files_that_end(): void
    {
        $folder = self::getContainer()->getParameter('session.save_path');
        // @phpstan-ignore staticMethod.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        self::assertIsString($folder);

        $handler = self::getContainer()->get('session.handler');

        self::assertEquals(new StrictSessionHandler(new ExpiringSessionFiles($folder)), $handler);
    }

    private function sessionLastUsed(string $id, int $secondsAgo): void
    {
        $file = $this->folder . '/sess_' . $id;
        new Filesystem()->dumpFile($file, '_sf2_attributes|' . \serialize(['member' => 'Jan B.']));
        new Filesystem()->touch($file, \time() - $secondsAgo);
    }

    private function sessionOfTheBrowser(): Session
    {
        $storage = $this->storage();
        $_COOKIE[$storage->getName()] = self::SESSION;
        $session = new Session($storage);
        $session->start();

        return $session;
    }

    private function storage(): NativeSessionStorage
    {
        $options = self::bootKernel()->getContainer()->getParameter('session.storage.options');
        // @phpstan-ignore staticMethod.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        self::assertIsArray($options);

        return new NativeSessionStorage($options, new StrictSessionHandler(new ExpiringSessionFiles($this->folder)));
    }
}
