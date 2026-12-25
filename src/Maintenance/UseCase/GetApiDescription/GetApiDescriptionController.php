<?php

declare(strict_types=1);

namespace App\Maintenance\UseCase\GetApiDescription;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Leaves itself out of the description: nelmio_api_doc.yaml skips this path.
 */
#[AsController]
final readonly class GetApiDescriptionController
{
    public function __construct(
        private GetApiDescriptionHandler $handler,
    ) {
    }

    #[Route('/docs.json', name: 'maintenance_get_api_description', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $folder = $request->getBaseUrl();
        $serverUrl = '' === $folder ? null : $request->getSchemeAndHttpHost() . $folder;

        return JsonResponse::fromJsonString(($this->handler)(new GetApiDescription($serverUrl))->json);
    }
}
