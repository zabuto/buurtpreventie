<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Session;

use App\Shared\Domain\Role;
use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Sessions and locks stand in STATE_DIR. A file the app writes elsewhere outlives the test run that made it.
 */
#[Group('functional')]
final class StateFolderTest extends ApiTestCase
{
    #[Test]
    public function the_app_keeps_sessions_and_locks_in_the_state_folder(): void
    {
        $folder = (string) \getenv('STATE_DIR');
        new Filesystem()->remove($folder);
        $client = self::createClient();
        self::actingAs($client, Role::Walker);

        $client->jsonRequest('POST', '/api/v1/auth/login-code', ['email' => 'sam@example.org']);

        self::assertResponseIsSuccessful();
        self::assertSame(
            ['sessions' => true, 'locks' => true],
            ['sessions' => self::hasFiles($folder . '/sessions/test'), 'locks' => self::hasFiles($folder . '/lock/test')],
        );
    }

    #[Test]
    public function an_installation_without_a_state_folder_keeps_them_in_var(): void
    {
        $container = self::getContainer();

        $default = $container->getParameter('env(STATE_DIR)');

        self::assertSame($container->getParameter('kernel.project_dir') . '/var', $default);
    }

    private static function hasFiles(string $folder): bool
    {
        return \is_dir($folder) && [] !== \array_diff((array) \scandir($folder), ['.', '..']);
    }
}
