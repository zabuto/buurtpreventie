<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The guard acts in production only, so only a kernel in that environment shows it is registered and answers with a
 * problem. The test client exists only in the test environment, so the kernel handles the request itself; in debug
 * mode, as a production kernel without it never rebuilds a container cache left by an earlier version of the code.
 */
#[Group('functional')]
final class HttpsInProductionTest extends KernelTestCase
{
    #[Test]
    public function a_production_installation_refuses_a_request_over_plain_http(): void
    {
        $response = self::handle('http://buurtpreventie.example.org/api/v1/health');

        self::assertSame(403, $response->getStatusCode());
        self::assertSame(
            [
                'type' => 'urn:buurtpreventie:problem:https_required',
                'title' => 'This app works over a secure connection only. Use the address that starts with https.',
                'status' => 403,
            ],
            \json_decode((string) $response->getContent(), true),
        );
    }

    #[Test]
    public function a_production_installation_answers_over_https(): void
    {
        $response = self::handle('https://buurtpreventie.example.org/api/v1/health');

        self::assertSame(200, $response->getStatusCode());
    }

    private static function handle(string $uri): Response
    {
        $kernel = self::bootKernel(['environment' => 'prod', 'debug' => true]);

        return $kernel->handle(Request::create($uri, server: ['HTTP_ACCEPT_LANGUAGE' => 'en-us']));
    }
}
