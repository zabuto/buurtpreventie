<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\ListOutcomes;

use OpenApi\Attributes as OA;

final readonly class ListOutcomesOutput
{
    /**
     * @param list<array{id: string, name: string, kind: string, archived: bool}> $outcomes by name
     */
    public function __construct(
        #[OA\Property(items: new OA\Items(
            required: ['id', 'name', 'kind', 'archived'],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'kind', type: 'string', enum: ['nothing_to_report', 'remarks', 'incident']),
                new OA\Property(property: 'archived', type: 'boolean'),
            ],
            type: 'object',
        ))]
        public array $outcomes,
    ) {
    }
}
