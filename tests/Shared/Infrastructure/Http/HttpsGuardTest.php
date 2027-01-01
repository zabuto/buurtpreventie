<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use App\Shared\Infrastructure\Http\HttpsGuard;
use App\Shared\Infrastructure\Http\HttpsRequired;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Over plain HTTP a password, login code or API token crosses the network readable. A redirect comes too late for a
 * request that carries one, so a production installation refuses every such request; development and the tests run on
 * plain HTTP.
 */
final class HttpsGuardTest extends TestCase
{
    #[Test]
    public function it_refuses_a_request_over_plain_http_in_production(): void
    {
        try {
            self::handle(new HttpsGuard(environment: 'prod'), 'http://buurtpreventie.example.org/api/v1/auth/login');
            $this->fail('A request over plain HTTP passed.');
        } catch (HttpsRequired $refusal) {
            $this->assertSame(403, $refusal->getStatusCode());
            $this->assertSame('https_required', $refusal->problemCode());
        }
    }

    #[Test]
    public function it_lets_a_request_over_https_through_in_production(): void
    {
        $event = self::handle(new HttpsGuard(environment: 'prod'), 'https://buurtpreventie.example.org/api/v1/auth/login');

        $this->assertFalse($event->hasResponse());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function environmentsOnPlainHttp(): iterable
    {
        yield 'development' => ['dev'];
        yield 'tests' => ['test'];
    }

    #[Test]
    #[DataProvider('environmentsOnPlainHttp')]
    public function it_lets_plain_http_through_outside_production(string $environment): void
    {
        $event = self::handle(new HttpsGuard($environment), 'http://localhost/api/v1/auth/login');

        $this->assertFalse($event->hasResponse());
    }

    private static function handle(HttpsGuard $guard, string $uri): RequestEvent
    {
        $kernel = self::createStub(HttpKernelInterface::class);
        $event = new RequestEvent($kernel, Request::create($uri, 'POST'), HttpKernelInterface::MAIN_REQUEST);

        $guard($event);

        return $event;
    }
}
