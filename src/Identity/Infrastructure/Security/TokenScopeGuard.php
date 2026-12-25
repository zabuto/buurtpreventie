<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\TokenScope;
use App\Identity\Infrastructure\Mcp\McpSwitch;
use App\Shared\Infrastructure\Http\RequestPath;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Holds a request with an API token to its scopes right after the firewall, read for reading, write for every change
 * and admin for everything under /api/v1/admin/, on top of which the voters decide on the roles. A browser session
 * passes, and every request to the MCP server is a POST, so there read lets a token in and ScopedReferenceHandler asks
 * write.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
final readonly class TokenScopeGuard
{
    private const string ADMIN_PREFIX = '/api/v1/admin';

    public function __construct(
        private TokenStorageInterface $tokenStorage,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $token = $this->tokenStorage->getToken();
        if (null === $token || !$token->hasAttribute(ApiTokenAuthenticator::SCOPES)) {
            return;
        }

        $required = self::requiredScope($event->getRequest());
        if (\in_array($required, ApiTokenAuthenticator::scopesOf($token), strict: true)) {
            return;
        }

        throw new InsufficientScope();
    }

    public static function requiredScope(Request $request): TokenScope
    {
        return match (true) {
            RequestPath::isUnder($request, self::ADMIN_PREFIX) => TokenScope::Admin,
            $request->isMethodSafe() || McpSwitch::isMcp($request) => TokenScope::Read,
            default => TokenScope::Write,
        };
    }
}
