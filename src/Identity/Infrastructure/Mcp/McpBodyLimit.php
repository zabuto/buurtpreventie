<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Mcp;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Refuses a body to the MCP server that is far larger than any call needs. The server takes four megabytes, and keeps
 * what a client of the handshake era says about itself in a file for an hour. Runs after TokenRateLimit, so a refused
 * request counts as a read.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 5)]
final readonly class McpBodyLimit
{
    /** Twice what the longest note takes when a client escapes every character. */
    public const int BYTES = 128 * 1024;

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !McpSwitch::isMcp($request) || null !== self::bodyWithin($request)) {
            return;
        }

        throw new HttpException(Response::HTTP_REQUEST_ENTITY_TOO_LARGE, \sprintf('A request to the MCP server is larger than %d bytes.', self::BYTES));
    }

    /**
     * @return string|null null when the body is above the limit; no more than that is read
     */
    public static function bodyWithin(Request $request): ?string
    {
        $body = (string) \stream_get_contents($request->getContent(asResource: true), self::BYTES + 1);

        return \strlen($body) > self::BYTES ? null : $body;
    }
}
