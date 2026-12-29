<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Shared\Infrastructure\Http\RequestPath;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Refuses every request with an API token to a path that manages tokens, a member's own or those of every member,
 * whatever its scopes: tokens are managed in the browser only, so a leaked token can neither make another nor list or
 * revoke one. The own activity and the export of own data leave out what they hold about tokens for such a request.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
final readonly class TokenManagementGuard
{
    private const string PATHS = '~^/api/v1/(me/tokens|admin/api-tokens|admin/members/[^/]+/api-tokens)(/|\z)~';

    public function __construct(
        private TokenStorageInterface $tokenStorage,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (1 !== \preg_match(self::PATHS, RequestPath::of($event->getRequest()))) {
            return;
        }

        $token = $this->tokenStorage->getToken();
        if (null === $token || !$token->hasAttribute(ApiTokenAuthenticator::SCOPES)) {
            return;
        }

        throw new BrowserOnly();
    }
}
