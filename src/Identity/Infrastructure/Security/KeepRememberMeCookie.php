<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\RememberMeAuthenticator;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\RememberMe\ResponseListener;

/**
 * Keeps the cookie of "stay logged in" after a refusal that says nothing about that cookie. Symfony clears it after every
 * refusal, as for a login, so this runs after its listener and withdraws the order to clear.
 */
#[AsEventListener(priority: -64)]
final readonly class KeepRememberMeCookie
{
    public function __invoke(LoginFailureEvent $event): void
    {
        if (!self::refusesAnotherProof($event) && !self::refusesUncheckedCookie($event)) {
            return;
        }

        $event->getRequest()->attributes->remove(ResponseListener::COOKIE_ATTR_NAME);
        $event->getRequest()->attributes->remove(ResponseListener::COOKIES_ATTR_NAME);
    }

    /**
     * A member who is logged in mistypes the code or password of a confirmation, or opens an invitation that has ended.
     */
    private static function refusesAnotherProof(LoginFailureEvent $event): bool
    {
        $authenticator = $event->getAuthenticator();

        return $authenticator instanceof ConfirmationAuthenticator || $authenticator instanceof InvitationAuthenticator;
    }

    /**
     * Failed logins from the same IP address, maybe of others, reached the limit, so nobody looked at the cookie.
     */
    private static function refusesUncheckedCookie(LoginFailureEvent $event): bool
    {
        return $event->getAuthenticator() instanceof RememberMeAuthenticator && $event->getException() instanceof TooManyLoginAttemptsAuthenticationException;
    }
}
