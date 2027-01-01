<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Request;

/**
 * The body of a request, read no further than the largest one the API and the MCP server take.
 */
final readonly class RequestBody
{
    /** Twice what the longest note takes when a client escapes every character. */
    public const int MOST_BYTES = 128 * 1024;

    /**
     * @return string|null null when the body is above the limit
     */
    public static function within(Request $request): ?string
    {
        $body = (string) \stream_get_contents($request->getContent(asResource: true), self::MOST_BYTES + 1);

        return \strlen($body) > self::MOST_BYTES ? null : $body;
    }
}
