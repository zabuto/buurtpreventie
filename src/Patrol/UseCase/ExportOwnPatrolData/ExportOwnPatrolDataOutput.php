<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\ExportOwnPatrolData;

use OpenApi\Attributes as OA;

final readonly class ExportOwnPatrolDataOutput
{
    /**
     * @param list<array{roundId: string, startsAt: string, daypart: string, status: string, meetingPoint: string|null, startNote: string|null, joinedAt: string|null, signedUpByCoordinator: bool, buddies: list<string|null>}> $rounds
     *     the buddies by display name only, null for an erased one
     * @param list<array{roundId: string, roundStartsAt: string, outcome: string, note: string|null, reportedAt: string}> $reports
     * @param list<array{roundId: string, text: string, postedAt: string}> $comments
     */
    public function __construct(
        #[OA\Property(items: new OA\Items(
            required: ['roundId', 'startsAt', 'daypart', 'status', 'meetingPoint', 'startNote', 'joinedAt', 'signedUpByCoordinator', 'buddies'],
            properties: [
                new OA\Property(property: 'roundId', type: 'string', format: 'uuid'),
                new OA\Property(property: 'startsAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'daypart', type: 'string', enum: ['morning', 'afternoon', 'evening']),
                new OA\Property(property: 'status', type: 'string', enum: ['seeking_buddy', 'staffed', 'walked', 'not_walked', 'cancelled']),
                new OA\Property(property: 'meetingPoint', type: ['string', 'null']),
                new OA\Property(property: 'startNote', type: ['string', 'null']),
                new OA\Property(property: 'joinedAt', type: ['string', 'null'], format: 'date-time'),
                new OA\Property(property: 'signedUpByCoordinator', type: 'boolean'),
                new OA\Property(
                    property: 'buddies',
                    description: 'Display names; null for an erased member.',
                    type: 'array',
                    items: new OA\Items(type: ['string', 'null']),
                ),
            ],
            type: 'object',
        ))]
        public array $rounds,
        #[OA\Property(items: new OA\Items(
            required: ['roundId', 'roundStartsAt', 'outcome', 'note', 'reportedAt'],
            properties: [
                new OA\Property(property: 'roundId', type: 'string', format: 'uuid'),
                new OA\Property(property: 'roundStartsAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'outcome', type: 'string'),
                new OA\Property(property: 'note', type: ['string', 'null']),
                new OA\Property(property: 'reportedAt', type: 'string', format: 'date-time'),
            ],
            type: 'object',
        ))]
        public array $reports,
        #[OA\Property(items: new OA\Items(
            required: ['roundId', 'text', 'postedAt'],
            properties: [
                new OA\Property(property: 'roundId', type: 'string', format: 'uuid'),
                new OA\Property(property: 'text', type: 'string'),
                new OA\Property(property: 'postedAt', type: 'string', format: 'date-time'),
            ],
            type: 'object',
        ))]
        public array $comments,
    ) {
    }
}
