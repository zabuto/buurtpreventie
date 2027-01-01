<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Refuses a body to the API that is far larger than any input needs, before the firewall or a controller decodes it:
 * a decoded list or object takes many times the memory of its text. A route that takes a file has the default
 * `_own_body_limit`, which the router sets before this runs, and reads no more than it needs itself. The MCP server has
 * McpBodyLimit, which runs after the request counted for its token.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
final readonly class RequestBodyLimit
{
    private const string OWN_LIMIT = '_own_body_limit';

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !RequestPath::isUnder($request, RequestPath::API) || $request->attributes->getBoolean(self::OWN_LIMIT)) {
            return;
        }

        if (null === RequestBody::within($request)) {
            throw new HttpException(Response::HTTP_REQUEST_ENTITY_TOO_LARGE, \sprintf('A request body is larger than %d bytes.', RequestBody::MOST_BYTES));
        }
    }
}
