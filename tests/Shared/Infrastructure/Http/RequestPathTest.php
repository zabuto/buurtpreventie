<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use App\Shared\Infrastructure\Http\RequestPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class RequestPathTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function paths(): iterable
    {
        yield 'plain' => ['/api/v1/rounds', '/api/v1/rounds'];
        yield 'encoded letter' => ['/api/v1/%61dmin/members', '/api/v1/admin/members'];
        yield 'encoded first segment' => ['/%61pi/v1/rounds', '/api/v1/rounds'];
        yield 'encoded percent, decoded once' => ['/%256Dcp', '/%6Dcp'];
        yield 'plus stays a plus' => ['/api/v1/a+b', '/api/v1/a+b'];
        yield 'query string left out' => ['/api/v1/rounds?from=%61', '/api/v1/rounds'];
    }

    /**
     * The router and the firewall decode the path once with rawurldecode() before they match it; a check that reads
     * it any other way judges a different path than the one that runs.
     */
    #[DataProvider('paths')]
    #[Test]
    public function it_gives_the_path_as_the_router_matches_it(string $uri, string $path): void
    {
        $this->assertSame($path, RequestPath::of(Request::create($uri)));
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function prefixes(): iterable
    {
        yield 'the prefix itself' => ['/mcp', '/mcp', true];
        yield 'below the prefix' => ['/api/v1/admin/members', '/api/v1/admin', true];
        yield 'encoded, below the prefix' => ['/api/v1/%61dmin/members', '/api/v1/admin', true];
        yield 'trailing slash' => ['/api/', '/api', true];
        yield 'longer segment' => ['/mcpx', '/mcp', false];
        yield 'longer segment below' => ['/apiv1/rounds', '/api', false];
        yield 'elsewhere' => ['/api/v1/me', '/api/v1/admin', false];
        yield 'encoded twice' => ['/%256Dcp', '/mcp', false];
    }

    #[DataProvider('prefixes')]
    #[Test]
    public function it_holds_a_path_under_a_prefix_only_for_the_prefix_and_below_it(string $uri, string $prefix, bool $under): void
    {
        $this->assertSame($under, RequestPath::isUnder(Request::create($uri), $prefix));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function machinePaths(): iterable
    {
        yield 'the API' => ['/api/v1/rounds', true];
        yield 'the MCP server' => ['/mcp', true];
        yield 'encoded MCP server' => ['/%6Dcp', true];
        yield 'the app' => ['/app/rounds', false];
        yield 'longer segment' => ['/apis', false];
    }

    #[DataProvider('machinePaths')]
    #[Test]
    public function it_tells_a_path_of_the_api_or_the_mcp_server_from_any_other(string $uri, bool $machine): void
    {
        $this->assertSame($machine, RequestPath::isApiOrMcp(Request::create($uri)));
    }
}
