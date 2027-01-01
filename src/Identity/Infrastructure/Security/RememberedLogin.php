<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Shared\Infrastructure\Security\MemberUser;
use DateTimeImmutable;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Authenticator\RememberMeAuthenticator;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\RememberMe\RememberMeDetails;
use Symfony\Component\Security\Http\RememberMe\ResponseListener;

/**
 * Leaves "stay logged in" with the end it got at the login, for the cookie and for the session that starts from it.
 * Symfony signs a new cookie for the whole period each time one starts a session, and a session lasts as long as
 * someone uses it, so a copy of the cookie would never end.
 */
#[AsEventListener]
final readonly class RememberedLogin
{
    public const string COOKIE = '__Host-buurtpreventie_remember';

    public function __invoke(LoginSuccessEvent $event): void
    {
        if (!$event->getAuthenticator() instanceof RememberMeAuthenticator) {
            return;
        }

        $event->getRequest()->attributes->remove(ResponseListener::COOKIE_ATTR_NAME);
        $event->getRequest()->attributes->remove(ResponseListener::COOKIES_ATTR_NAME);

        $token = $event->getAuthenticatedToken();
        $user = $token->getUser();
        \assert($user instanceof MemberUser, 'The browser firewall loads a member.');
        $cookie = RememberMeDetails::fromRawCookie($event->getRequest()->cookies->getString(self::COOKIE));
        $token->setUser($user->endingAt(new DateTimeImmutable('@' . $cookie->getExpires())));
    }
}
