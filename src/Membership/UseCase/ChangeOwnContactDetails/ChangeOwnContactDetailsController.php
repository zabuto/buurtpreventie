<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ChangeOwnContactDetails;

use App\Shared\Infrastructure\Http\JsonBody;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ChangeOwnContactDetailsController
{
    public function __construct(
        private ChangeOwnContactDetailsHandler $handler,
    ) {
    }

    /**
     * Always for the member acting: a member id in the body is refused as an unknown field.
     */
    #[OA\Patch(summary: 'Changes your own contact details, sharing consent, language and mail settings.')]
    #[Route('/me', name: 'membership_change_own_contact_details', methods: ['PATCH'])]
    #[OA\Response(response: 204, description: 'Changed.')]
    public function __invoke(#[JsonBody] ChangeOwnContactDetails $input): Response
    {
        ($this->handler)(new ChangeOwnContactDetails(
            $input->phone,
            $input->address,
            $input->consentContactShare,
            $input->notifyOpenRounds,
            $input->language,
        ));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
