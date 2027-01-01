<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Shared\Infrastructure\Security\MemberUser;
use Override;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\CustomCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

/**
 * Makes the session of the member recent on POST /api/v1/auth/confirm, before a sensitive action, with a code from
 * POST /api/v1/auth/login-code or with the password. Only the member of the session confirms. A refusal leaves the
 * session and the "stay logged in" cookie (RefusalThatKeepsCookie) alone, and only a failure reaches the audit log, as a
 * confirmation is no login.
 */
final class ConfirmationAuthenticator extends AbstractAuthenticator
{
    public const string ROUTE = 'auth_confirm';

    public function __construct(
        private readonly PasswordCheck $passwordCheck,
        private readonly LoginCodeCheck $codeCheck,
        private readonly MemberUserProvider $users,
        private readonly LoginResponses $responses,
        private readonly TokenStorageInterface $tokenStorage,
    ) {
    }

    #[Override]
    public function supports(Request $request): bool
    {
        return self::ROUTE === $request->attributes->get('_route') && $request->isMethod('POST');
    }

    /**
     * @throws LoginRefused without a session, or for a code without a challenge id
     */
    #[Override]
    public function authenticate(Request $request): Passport
    {
        $payload = LoginPayload::of($request);
        $member = $this->tokenStorage->getToken()?->getUser();
        if (!$member instanceof MemberUser) {
            throw new LoginRefused('no_session', problem: 'unauthorized');
        }

        return $payload->holdsCode() ? $this->byCode($member, $payload) : $this->byPassword($member, $payload);
    }

    #[Override]
    public function createToken(Passport $passport, string $firewallName): TokenInterface
    {
        return $this->responses->stamp(parent::createToken($passport, $firewallName));
    }

    #[Override]
    public function onAuthenticationSuccess(Request $request, #[SensitiveParameter] TokenInterface $token, string $firewallName): Response
    {
        return $this->responses->succeeded($request, $token, null);
    }

    #[Override]
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        return $this->responses->failed($request, $exception, LoginPayload::of($request)->holdsCode() ? LoginMethod::Code : LoginMethod::Password);
    }

    /**
     * The login throttling counts per challenge, as for a login with a code: five wrong attempts end that code and
     * leave the next one usable.
     */
    private function byCode(MemberUser $member, LoginPayload $payload): Passport
    {
        $challengeId = $payload->text('challengeId');
        if ('' === $challengeId) {
            throw new LoginRefused('unknown_challenge', problem: 'login_code_ended');
        }

        $throttlingKey = \substr($challengeId, 0, 64);

        return new Passport(
            new UserBadge($throttlingKey, fn(): UserInterface => $this->users->loadUserByIdentifier($member->getUserIdentifier())),
            new CustomCredentials(
                fn(#[SensitiveParameter] mixed $code): bool => $this->codeCheck->confirm($member, $challengeId, \is_string($code) ? $code : ''),
                $payload->text('code'),
            ),
        );
    }

    private function byPassword(MemberUser $member, LoginPayload $payload): Passport
    {
        return new Passport(
            new UserBadge($member->getUserIdentifier(), $this->users->loadUserByIdentifier(...)),
            new CustomCredentials(
                fn(#[SensitiveParameter] mixed $password, UserInterface $user): bool => $this->passwordCheck->verify($user, $password),
                $payload->text('password'),
            ),
        );
    }
}
