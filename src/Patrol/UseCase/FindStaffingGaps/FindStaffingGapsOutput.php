<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\FindStaffingGaps;

use OpenApi\Attributes as OA;

final readonly class FindStaffingGapsOutput
{
    /**
     * @param list<array{
     *     id: string,
     *     startsAt: string,
     *     daypart: string,
     *     status: string,
     *     walkerCount: int,
     *     minimumWalkers: int,
     *     maximumWalkers: int,
     *     walkersNeeded: int,
     *     openSpots: int,
     *     meetingPoint: string|null,
     *     signedUp: bool,
     *     walkers: list<string>,
     * }> $gaps by start; signedUp says whether the member asking walks the round, walkers holds the display names of the
     *     active walkers, earliest joined first
     */
    public function __construct(
        #[OA\Property(items: new OA\Items(
            required: [
                'id',
                'startsAt',
                'daypart',
                'status',
                'walkerCount',
                'minimumWalkers',
                'maximumWalkers',
                'walkersNeeded',
                'openSpots',
                'meetingPoint',
                'signedUp',
                'walkers',
            ],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'startsAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'daypart', type: 'string', enum: ['morning', 'afternoon', 'evening']),
                new OA\Property(property: 'status', type: 'string', enum: ['seeking_buddy', 'staffed', 'walked', 'not_walked', 'cancelled']),
                new OA\Property(property: 'walkerCount', type: 'integer'),
                new OA\Property(property: 'minimumWalkers', type: 'integer'),
                new OA\Property(property: 'maximumWalkers', type: 'integer'),
                new OA\Property(property: 'walkersNeeded', type: 'integer'),
                new OA\Property(property: 'openSpots', type: 'integer'),
                new OA\Property(property: 'meetingPoint', type: ['string', 'null']),
                new OA\Property(property: 'signedUp', description: 'Whether the member who asks walks the round.', type: 'boolean'),
                new OA\Property(
                    property: 'walkers',
                    description: 'The display names of the active walkers, earliest joined first.',
                    type: 'array',
                    items: new OA\Items(type: 'string'),
                ),
            ],
            type: 'object',
        ))]
        public array $gaps,
    ) {
    }
}
