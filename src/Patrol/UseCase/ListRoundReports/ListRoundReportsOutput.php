<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\ListRoundReports;

use OpenApi\Attributes as OA;

final readonly class ListRoundReportsOutput
{
    /**
     * @param list<array{
     *     id: string,
     *     roundId: string,
     *     roundStartsAt: string,
     *     daypart: string,
     *     meetingPoint: string|null,
     *     walkerCount: int,
     *     outcomeId: string,
     *     outcome: string,
     *     outcomeKind: string,
     *     note: string|null,
     *     authorDisplayName: string|null,
     *     reportedAt: string,
     * }> $reports by start of the round; a null authorDisplayName is an erased member
     */
    public function __construct(
        #[OA\Property(items: new OA\Items(
            required: [
                'id',
                'roundId',
                'roundStartsAt',
                'daypart',
                'meetingPoint',
                'walkerCount',
                'outcomeId',
                'outcome',
                'outcomeKind',
                'note',
                'authorDisplayName',
                'reportedAt',
            ],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'roundId', type: 'string', format: 'uuid'),
                new OA\Property(property: 'roundStartsAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'daypart', type: 'string', enum: ['morning', 'afternoon', 'evening']),
                new OA\Property(property: 'meetingPoint', type: ['string', 'null']),
                new OA\Property(property: 'walkerCount', type: 'integer'),
                new OA\Property(property: 'outcomeId', type: 'string', format: 'uuid'),
                new OA\Property(property: 'outcome', type: 'string'),
                new OA\Property(property: 'outcomeKind', type: 'string', enum: ['nothing_to_report', 'remarks', 'incident']),
                new OA\Property(property: 'note', type: ['string', 'null']),
                new OA\Property(property: 'authorDisplayName', description: 'Null for an erased member.', type: ['string', 'null']),
                new OA\Property(property: 'reportedAt', type: 'string', format: 'date-time'),
            ],
            type: 'object',
        ))]
        public array $reports,
    ) {
    }
}
