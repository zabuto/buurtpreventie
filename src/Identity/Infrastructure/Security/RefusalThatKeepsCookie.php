<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\RememberMeAuthenticator;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\RememberMe\ResponseListener;

/**
 * Leaves the cookie of "stay logged in" alone after a refusal that says nothing about it: a member mistypes the code or
 * password of a confirmation or opens an invitation that has ended, or the cookie comes in while failed logins from the same IP address reached the limit.
 * Symfony clears that cookie after every refusal, as for a login, so this runs after its listener and withdraws the
 * order to clear.
 */
#[AsEventListener(priority: -64)]
final readonly class RefusalThatKeepsCookie
{
    public function __invoke(LoginFailureEvent $event): void
    {
        $authenticator = $event->getAuthenticator();
        $overTheLimit = $authenticator instanceof RememberMeAuthenticator && $event->getException() instanceof TooManyLoginAttemptsAuthenticationException;
        if (!$overTheLimit && !$authenticator instanceof ConfirmationAuthenticator && !$authenticator instanceof InvitationAuthenticator) {
            return;
        }

        $event->getRequest()->attributes->remove(ResponseListener::COOKIE_ATTR_NAME);
        $event->getRequest()->attributes->remove(ResponseListener::COOKIES_ATTR_NAME);
    }
}
