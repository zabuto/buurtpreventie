<?php

declare(strict_types=1);

namespace App\Identity\UseCase\RequestLoginCode;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class RequestLoginCodeController
{
    public const string ROUTE = 'identity_request_login_code';

    public function __construct(
        private RequestLoginCodeHandler $handler,
    ) {
    }

    #[OA\Post(summary: 'Sends a login code by email.')]
    #[Route('/auth/login-code', name: self::ROUTE, methods: ['POST'])]
    #[OA\Response(
        response: 202,
        description: 'Always, also for an unknown address: the id of the request the code belongs to.',
        content: new OA\JsonContent(ref: new Model(type: RequestLoginCodeOutput::class)),
    )]
    #[OA\Response(
        response: 429,
        description: 'Too many requests for this address or from this connection; Retry-After says when to try again.',
        content: new OA\MediaType(mediaType: 'application/problem+json', schema: new OA\Schema(ref: '#/components/schemas/Problem')),
    )]
    public function __invoke(#[MapRequestPayload(acceptFormat: 'json')] RequestLoginCode $input): JsonResponse
    {
        return new JsonResponse(($this->handler)($input), Response::HTTP_ACCEPTED);
    }
}
