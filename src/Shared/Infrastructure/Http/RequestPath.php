<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Request;

/**
 * The path of a request as the router and the firewall match it: decoded once with rawurldecode(). Every check that
 * decides on the path reads it here, so the check and the route it guards judge the same path.
 */
final readonly class RequestPath
{
    public const string API = '/api';
    public const string MCP = '/mcp';

    public static function of(Request $request): string
    {
        return \rawurldecode($request->getPathInfo());
    }

    /**
     * Whether the path is the prefix itself or lies below it. The prefix has no trailing slash.
     */
    public static function isUnder(Request $request, string $prefix): bool
    {
        $path = self::of($request);

        return $prefix === $path || \str_starts_with($path, $prefix . '/');
    }

    /**
     * Whether a machine reads the answer: the API or the MCP server, never a page of the app.
     */
    public static function isApiOrMcp(Request $request): bool
    {
        return self::isUnder($request, self::API) || self::isUnder($request, self::MCP);
    }
}
