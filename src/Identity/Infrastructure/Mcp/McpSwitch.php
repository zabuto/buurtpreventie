<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Mcp;

use App\Settings\UseCase\GetMcpAccess\GetMcpAccess;
use App\Settings\UseCase\GetMcpAccess\GetMcpAccessHandler;
use App\Shared\Infrastructure\Http\ProblemResponses;
use App\Shared\Infrastructure\Http\RequestPath;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Answers every request to the MCP server with 404 while the association keeps MCP off. Runs before the router and the
 * firewall: a wrong method gets the same 404 instead of a 405 that names the right ones, a token is neither looked up nor
 * marked as used, and an association without MCP shows no sign of one.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 33)]
final readonly class McpSwitch
{
    public const string PATH = RequestPath::MCP;

    public function __construct(
        private GetMcpAccessHandler $access,
        private ProblemResponses $problems,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || !self::isMcp($event->getRequest())) {
            return;
        }

        if (($this->access)(new GetMcpAccess())->allowed) {
            return;
        }

        $event->setResponse($this->problems->create(Response::HTTP_NOT_FOUND, 'not_found'));
    }

    /**
     * Whether the request goes to the MCP server, by its path as the router matches it, so the switch and the roles on
     * MCP hold for every form of that path.
     */
    public static function isMcp(Request $request): bool
    {
        return RequestPath::isUnder($request, self::PATH);
    }
}
