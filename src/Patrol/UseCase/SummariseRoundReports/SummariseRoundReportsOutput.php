<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\SummariseRoundReports;

use OpenApi\Attributes as OA;

final readonly class SummariseRoundReportsOutput
{
    /**
     * @param int $reports the reports of the rounds that start in the period
     * @param int $incidents the reports with an outcome of the kind incident
     * @param list<array{outcomeId: string, outcome: string, outcomeKind: string, count: int}> $outcomes each outcome
     *     reported at least once, most reported first
     * @param list<array{month: string, incidents: int}> $incidentsByMonth every local month of the period, also
     *     without incidents
     */
    public function __construct(
        public string $from,
        public string $to,
        public int $reports,
        public int $incidents,
        #[OA\Property(items: new OA\Items(
            required: ['outcomeId', 'outcome', 'outcomeKind', 'count'],
            properties: [
                new OA\Property(property: 'outcomeId', type: 'string', format: 'uuid'),
                new OA\Property(property: 'outcome', type: 'string'),
                new OA\Property(property: 'outcomeKind', type: 'string', enum: ['nothing_to_report', 'remarks', 'incident']),
                new OA\Property(property: 'count', type: 'integer'),
            ],
            type: 'object',
        ))]
        public array $outcomes,
        #[OA\Property(items: new OA\Items(
            required: ['month', 'incidents'],
            properties: [
                new OA\Property(property: 'month', description: 'Such as 2026-11.', type: 'string'),
                new OA\Property(property: 'incidents', type: 'integer'),
            ],
            type: 'object',
        ))]
        public array $incidentsByMonth,
    ) {
    }
}
