<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use PHPUnit\Framework\Attributes\DataProvider;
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
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function plainHttpRequests(): iterable
    {
        yield 'an existing address' => ['GET', '/api/v1/health'];
        yield 'an unknown address' => ['GET', '/api/v1/nothing-here'];
        yield 'a wrong method' => ['DELETE', '/api/v1/health'];
        yield 'the MCP server while it is off' => ['POST', '/mcp'];
    }

    /**
     * The router and the MCP switch answer before the firewall; the guard answers before them, so a client over plain
     * HTTP learns only that it must use HTTPS.
     */
    #[DataProvider('plainHttpRequests')]
    #[Test]
    public function a_production_installation_refuses_a_request_over_plain_http(string $method, string $path): void
    {
        $response = self::handle($method, 'http://buurtpreventie.example.org' . $path);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame(
            [
                'type' => 'urn:buurtpreventie:problem:https_required',
                'title' =>
                    'This app works over a secure connection only. Use the address that starts with https. Did '
                        . 'you send a password or token? Then choose a new password, or revoke the token and create a new one.',
                'status' => 403,
            ],
            \json_decode((string) $response->getContent(), true),
        );
    }

    /**
     * Outside the API Symfony renders the refusal through its error controller in a sub-request, which the guard must
     * let through.
     */
    #[Test]
    public function a_production_installation_refuses_a_request_outside_the_api_over_plain_http(): void
    {
        $response = self::handle('POST', 'http://buurtpreventie.example.org/nothing-here');

        $this->assertSame(403, $response->getStatusCode());
    }

    #[Test]
    public function a_production_installation_answers_over_https(): void
    {
        $response = self::handle('GET', 'https://buurtpreventie.example.org/api/v1/health');

        $this->assertSame(200, $response->getStatusCode());
    }

    /**
     * Only a trusted proxy may say that the client came over HTTPS, and the app trusts none by default.
     */
    #[Test]
    public function a_production_installation_ignores_a_client_that_claims_https(): void
    {
        $response = self::handle('GET', 'http://buurtpreventie.example.org/api/v1/health', ['HTTP_X_FORWARDED_PROTO' => 'https']);

        $this->assertSame(403, $response->getStatusCode());
    }

    /**
     * @param array<string, string> $headers
     */
    private static function handle(string $method, string $uri, array $headers = []): Response
    {
        $kernel = self::bootKernel(['environment' => 'prod', 'debug' => true]);

        return $kernel->handle(Request::create($uri, $method, server: ['HTTP_ACCEPT_LANGUAGE' => 'en-us', ...$headers]));
    }
}
