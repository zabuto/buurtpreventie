<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\DeleteRoundReport;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[AsController]
final readonly class DeleteRoundReportController
{
    public function __construct(
        private DeleteRoundReportHandler $handler,
    ) {
    }

    #[OA\Delete(summary: 'Deletes the report of a round.')]
    #[Route('/reports/{reportId}', name: 'patrol_delete_round_report', requirements: ['reportId' => Requirement::UUID], methods: ['DELETE'])]
    #[OA\Response(response: 204, description: 'Deleted.')]
    public function __invoke(string $reportId): Response
    {
        ($this->handler)(new DeleteRoundReport($reportId));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
