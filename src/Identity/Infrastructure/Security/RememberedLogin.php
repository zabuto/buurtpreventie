<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Authenticator\RememberMeAuthenticator;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\RememberMe\ResponseListener;

/**
 * Leaves "stay logged in" with the end it got at the login. Symfony signs a new cookie for the whole period each time
 * one starts a session, so a copy that someone uses now and then would never end.
 */
#[AsEventListener]
final readonly class RememberedLogin
{
    public function __invoke(LoginSuccessEvent $event): void
    {
        if (!$event->getAuthenticator() instanceof RememberMeAuthenticator) {
            return;
        }

        $event->getRequest()->attributes->remove(ResponseListener::COOKIE_ATTR_NAME);
        $event->getRequest()->attributes->remove(ResponseListener::COOKIES_ATTR_NAME);
    }
}
