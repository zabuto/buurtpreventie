<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Mcp;

use App\Shared\Infrastructure\Http\RequestBody;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Refuses a body to the MCP server that is far larger than any call needs, as the bundle has no setting for it. Runs
 * after TokenRateLimit, so a refused request counts as a read.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 5)]
final readonly class McpBodyLimit
{
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !McpSwitch::isMcp($request) || null !== RequestBody::within($request)) {
            return;
        }

        throw new HttpException(Response::HTTP_REQUEST_ENTITY_TOO_LARGE, \sprintf(
            'A request to the MCP server is larger than %d bytes.',
            RequestBody::MOST_BYTES,
        ));
    }
}
