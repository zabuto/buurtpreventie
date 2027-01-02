<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\SummariseRoundReports;

use App\Shared\Infrastructure\Http\QueryString;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class SummariseRoundReportsController
{
    public function __construct(
        private SummariseRoundReportsHandler $handler,
    ) {
    }

    #[OA\Get(summary: 'Counts the reports of a period per outcome, and the incidents per month.')]
    #[Route('/reports/summary', name: 'patrol_summarise_round_reports', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'The reports of the period counted per outcome, and the incidents per month.',
        content: new OA\JsonContent(ref: new Model(type: SummariseRoundReportsOutput::class)),
    )]
    public function __invoke(#[QueryString] SummariseRoundReports $input): JsonResponse
    {
        return new JsonResponse(($this->handler)($input));
    }
}
