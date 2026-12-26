<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\RememberMe\ResponseListener;

/**
 * Leaves the cookie of "stay logged in" alone when a member mistypes the code or password of a confirmation. Symfony
 * clears that cookie after every refusal, as for a login, so this runs after its listener and withdraws the order to clear.
 */
#[AsEventListener(priority: -64)]
final readonly class RefusedConfirmation
{
    public function __invoke(LoginFailureEvent $event): void
    {
        if (!$event->getAuthenticator() instanceof ConfirmationAuthenticator) {
            return;
        }

        $event->getRequest()->attributes->remove(ResponseListener::COOKIE_ATTR_NAME);
        $event->getRequest()->attributes->remove(ResponseListener::COOKIES_ATTR_NAME);
    }
}
