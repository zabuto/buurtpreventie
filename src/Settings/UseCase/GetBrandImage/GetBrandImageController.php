<?php

declare(strict_types=1);

namespace App\Settings\UseCase\GetBrandImage;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class GetBrandImageController
{
    public function __construct(
        private GetBrandImageHandler $handler,
    ) {
    }

    /**
     * A new image gets new file names, so a file never changes and may be cached for a year.
     */
    #[OA\Get(summary: 'Gives one size of the logo or icon.')]
    #[Route('/media/brand/{file}', name: 'settings_get_brand_image', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'One size of the logo or icon.',
        content: new OA\MediaType(mediaType: 'image/png', schema: new OA\Schema(type: 'string', format: 'binary')),
    )]
    public function __invoke(string $file): Response
    {
        $output = ($this->handler)(new GetBrandImage($file));

        return new Response($output->content, Response::HTTP_OK, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
