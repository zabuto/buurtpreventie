<?php

declare(strict_types=1);

namespace App\Identity\UseCase\SetPassword;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class SetPasswordController
{
    public function __construct(
        private SetPasswordHandler $handler,
    ) {
    }

    /**
     * Always for the member acting: a member id in the body counts for nothing.
     */
    #[OA\Put(summary: 'Sets your own password.')]
    #[Route('/me/password', name: 'identity_set_password', methods: ['PUT'])]
    #[OA\Response(response: 204, description: 'The new password is set; every other remembered device has to log in again.')]
    #[OA\Response(
        response: 422,
        description: 'invalid_input when the password is shorter than 15 characters or longer than 4,096 bytes; '
            . 'password_too_weak when it is easy to guess: a common password, one holding the name or the part before the @ '
            . 'of the email address of the member, or one too simple for a passphrase.',
        content: new OA\MediaType(mediaType: 'application/problem+json', schema: new OA\Schema(ref: '#/components/schemas/Problem')),
    )]
    public function __invoke(#[MapRequestPayload] SetPassword $input): Response
    {
        ($this->handler)(new SetPassword($input->password));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
