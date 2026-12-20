<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * A production installation answers no request over plain HTTP: a client that sends a password, login code or token
 * that way gets an error at once, not an answer it goes on with. A redirect would come after the request, which is why
 * public/.htaccess redirects only GET and HEAD. Behind a proxy, isSecure() trusts the proxy in SYMFONY_TRUSTED_PROXIES.
 * Runs after Symfony's locale listener, so the refusal is in the client's language, and before the firewall and every
 * guard, so no password check or rate limit acts on the request.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 12)]
final readonly class HttpsGuard
{
    public function __construct(
        #[Autowire(param: 'kernel.environment')]
        private string $environment,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if ('prod' !== $this->environment || $event->getRequest()->isSecure()) {
            return;
        }

        throw new HttpsRequired();
    }
}
