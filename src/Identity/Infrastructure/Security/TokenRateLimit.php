<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Infrastructure\Mcp\McpBodyLimit;
use App\Identity\Infrastructure\Mcp\McpSwitch;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Holds every request with an API token, on /api/v1 and /mcp, to the limits of that token, right after the firewall
 * and the scope check, so a refused token never counts. A browser session does not count. Every message to the MCP
 * server is a read, also when one request carries a list of them: which tool it calls is known only to
 * ScopedReferenceHandler, which counts a write there.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 6)]
final readonly class TokenRateLimit
{
    public function __construct(
        private TokenLimits $limits,
        private TokenStorageInterface $tokenStorage,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $tokenId = ApiTokenAuthenticator::tokenIdOf($this->tokenStorage->getToken());
        if (null === $tokenId) {
            return;
        }

        $request = $event->getRequest();
        if (!$request->isMethodSafe() && !McpSwitch::isMcp($request)) {
            $this->limits->write($tokenId);

            return;
        }

        $this->limits->read($tokenId);
        for ($further = self::furtherMessages($request); $further > 0; --$further) {
            $this->limits->read($tokenId);
        }
    }

    /**
     * A body above the limit counts as one call: McpBodyLimit refuses it unread.
     */
    private static function furtherMessages(Request $request): int
    {
        if (!McpSwitch::isMcp($request)) {
            return 0;
        }

        $messages = \json_decode(McpBodyLimit::bodyWithin($request) ?? '', associative: true);

        return \is_array($messages) && \array_is_list($messages) ? \max(0, \count($messages) - 1) : 0;
    }
}
