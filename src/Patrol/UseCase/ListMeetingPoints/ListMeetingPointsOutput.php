<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\ListMeetingPoints;

use OpenApi\Attributes as OA;

final readonly class ListMeetingPointsOutput
{
    /**
     * @param list<array{id: string, name: string, latitude: float|null, longitude: float|null, archived: bool}> $meetingPoints by name
     */
    public function __construct(
        #[OA\Property(items: new OA\Items(
            required: ['id', 'name', 'latitude', 'longitude', 'archived'],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'latitude', type: ['number', 'null']),
                new OA\Property(property: 'longitude', type: ['number', 'null']),
                new OA\Property(property: 'archived', type: 'boolean'),
            ],
            type: 'object',
        ))]
        public array $meetingPoints,
    ) {
    }
}
