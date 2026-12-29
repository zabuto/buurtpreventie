<?php

declare(strict_types=1);

namespace App\Settings\UseCase\ChangeSettings;

use App\Shared\Infrastructure\Http\JsonBody;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ChangeSettingsController
{
    public function __construct(
        private ChangeSettingsHandler $handler,
    ) {
    }

    #[OA\Patch(summary: 'Changes the settings of the association.')]
    #[Route('/admin/settings', name: 'settings_change', methods: ['PATCH'])]
    #[OA\Response(response: 204, description: 'Changed; a refused value leaves every setting as it was.')]
    public function __invoke(#[JsonBody] ChangeSettings $input): Response
    {
        ($this->handler)($input);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
