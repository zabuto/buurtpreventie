<?php

declare(strict_types=1);

namespace App\Audit\UseCase\ListOwnActivity;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ListOwnActivityController
{
    public function __construct(
        private ListOwnActivityHandler $handler,
    ) {
    }

    #[OA\Get(summary: 'Lists your own actions from the audit log.')]
    #[Route('/me/activity', name: 'audit_list_own_activity', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'A page of the audit entries of your own actions, newest first; a request with an API token gets none about API tokens.',
        content: new OA\JsonContent(ref: new Model(type: ListOwnActivityOutput::class)),
    )]
    public function __invoke(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)]
        ListOwnActivity $input = new ListOwnActivity(),
    ): JsonResponse {
        return new JsonResponse(($this->handler)($input));
    }
}
