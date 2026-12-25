<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\PasswordHasher;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * The address and password of a login request. A missing or non-text field is empty, so it fails like a wrong one.
 */
final readonly class LoginCredentials
{
    /**
     * @param array<string, mixed> $rememberMe the parameters of the remember-me badge
     */
    private function __construct(
        public string $email,
        #[SensitiveParameter]
        public string $password,
        public array $rememberMe,
    ) {
    }

    /**
     * @throws BadRequestHttpException for a body that is no JSON object
     * @throws LoginRefused for a password too long to hash, or without an address: Symfony takes no empty user
     *                      identifier
     */
    public static function of(Request $request): self
    {
        $payload = LoginPayload::of($request);
        $password = $payload->text('password');
        // A longer password would end the dummy hash of a refusal in an error.
        if (\strlen($password) > PasswordHasher::MAX_PASSWORD_BYTES) {
            throw new LoginRefused('password_too_long');
        }

        $email = \trim($payload->text('email'));
        if ('' === $email) {
            throw new LoginRefused('no_address', blankField: 'email');
        }

        return new self($email, $password, $payload->rememberMe());
    }
}
