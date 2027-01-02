<?php

declare(strict_types=1);

namespace App\Settings\UseCase\GetPublicConfig;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class GetPublicConfigController
{
    public function __construct(
        private GetPublicConfigHandler $handler,
    ) {
    }

    #[OA\Get(summary: 'Gives the name, look and texts of the association.')]
    #[Route('/config', name: 'settings_get_public_config', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Name, colours, images, texts and staffing of the association; the contact, the contact links and the version for a member only. Accept-Language picks the language of a standard text.',
        content: new OA\JsonContent(ref: new Model(type: GetPublicConfigOutput::class)),
    )]
    #[OA\Response(response: 401, description: 'The request carries an API token that is refused; the answer has no body.')]
    #[OA\Response(
        response: 403,
        description: 'The request carries an API token without the scope read.',
        content: new OA\MediaType(mediaType: 'application/problem+json', schema: new OA\Schema(ref: '#/components/schemas/Problem')),
    )]
    #[OA\Response(
        response: 429,
        description: 'The request carries an API token that is over its limit; Retry-After says when to try again.',
        content: new OA\MediaType(mediaType: 'application/problem+json', schema: new OA\Schema(ref: '#/components/schemas/Problem')),
    )]
    public function __invoke(Request $request): JsonResponse
    {
        return new JsonResponse(($this->handler)(new GetPublicConfig(self::languageAskedFor($request))));
    }

    /**
     * Without Accept-Language the locale is the default of the app, which is no choice of whoever asks.
     */
    private static function languageAskedFor(Request $request): ?string
    {
        return [] === $request->getLanguages() ? null : $request->getLocale();
    }
}
