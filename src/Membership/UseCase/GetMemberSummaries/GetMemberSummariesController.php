<?php

declare(strict_types=1);

namespace App\Membership\UseCase\GetMemberSummaries;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class GetMemberSummariesController
{
    public function __construct(
        private GetMemberSummariesHandler $handler,
    ) {
    }

    #[OA\Get(summary: 'Lists the active members, with the contact details they share.')]
    #[Route('/members', name: 'membership_get_member_summaries', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'The active members; phone number and address only of a member who consents.',
        content: new OA\JsonContent(ref: new Model(type: GetMemberSummariesOutput::class)),
    )]
    public function __invoke(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)]
        GetMemberSummaries $input = new GetMemberSummaries(),
    ): JsonResponse {
        return new JsonResponse(($this->handler)($input));
    }
}
