<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ExportOwnData;

use DateTimeImmutable;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ExportOwnDataController
{
    public function __construct(
        private ExportOwnDataHandler $handler,
    ) {
    }

    #[OA\Get(summary: 'Exports your own data as a JSON file.')]
    #[Route('/me/export', name: 'membership_export_own_data', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Profile, last login, rounds, own reports and comments, tokens that are not revoked (null for a request with an API token) and own activity (without entries about API tokens for such a request), as a JSON file to save (Content-Disposition: attachment).',
        content: new OA\JsonContent(ref: new Model(type: ExportOwnDataOutput::class)),
    )]
    public function __invoke(): JsonResponse
    {
        $export = ($this->handler)(new ExportOwnData());

        return new JsonResponse(
            $export,
            headers: ['Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, self::fileNameOf($export))],
        );
    }

    private static function fileNameOf(ExportOwnDataOutput $export): string
    {
        return \sprintf('buurtpreventie-gegevens-%s.json', new DateTimeImmutable($export->exportedAt)->format('Y-m-d-Hi'));
    }
}
