<?php

declare(strict_types=1);

namespace App\Tests\Hosting;

use App\Kernel;
use Closure;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Where the project sits in the web root, .htaccess and public/.htaccess send every request that is not a file in
 * public/ to index.php in the project root. Symfony takes the base path of the app from the address of that script:
 * from public/index.php it would find none, and no route would match an installation in a path.
 */
#[Group('functional')]
final class FrontControllerTest extends WebTestCase
{
    private const string PROJECT_ROOT = __DIR__ . '/../..';

    #[Test]
    public function the_front_controller_in_the_project_root_returns_the_app(): void
    {
        /** @var Closure(array{APP_ENV: string, APP_DEBUG: bool}): Kernel $app */
        $app = require self::PROJECT_ROOT . '/index.php';

        $kernel = $app(['APP_ENV' => 'test', 'APP_DEBUG' => false]);

        $this->assertSame('test', $kernel->getEnvironment());
    }

    #[Test]
    public function a_request_through_the_root_front_controller_reaches_its_route_in_a_path(): void
    {
        $client = self::createClient();

        $client->request('GET', '/buurtpreventie/api/v1/health', server: [
            'SCRIPT_NAME' => '/buurtpreventie/index.php',
            'SCRIPT_FILENAME' => '/srv/www/buurtpreventie/index.php',
        ]);

        self::assertResponseIsSuccessful();
        $this->assertSame('{"status":"ok"}', $client->getResponse()->getContent());
    }
}
