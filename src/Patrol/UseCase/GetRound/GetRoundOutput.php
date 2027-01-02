<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\GetRound;

use OpenApi\Attributes as OA;

final readonly class GetRoundOutput
{
    /**
     * @param array{id: string, name: string, latitude: float|null, longitude: float|null}|null $meetingPoint
     * @param list<array{id: string, displayName: string|null, name: string|null, phone: string|null}> $walkers
     *     active walkers only, earliest joined first; name and phone null for what the reader may not see
     * @param string|null $cancelReason why a cancelled round was not walked, when given
     * @param int $inactiveWalkerCount walkers who are deactivated, erased or unknown
     * @param array{
     *     id: string,
     *     outcome: string,
     *     outcomeKind: string,
     *     note: string|null,
     *     authorId: string,
     *     authorDisplayName: string|null,
     *     reportedAt: string,
     *     channel: string|null,
     * }|null $report a null authorDisplayName is an erased member; the note is null for whoever may not read it, the
     *     channel for a report stored before it was kept
     * @param list<array{id: string, authorId: string, authorDisplayName: string|null, text: string, postedAt: string, channel: string|null}> $comments
     *     oldest first, empty for whoever may not read them; a null authorDisplayName is an erased member, a null channel
     *     a comment stored before it was kept
     * @param list<string> $actions what the reader can do with the round at this moment
     */
    public function __construct(
        public string $id,
        public string $startsAt,
        public string $daypart,
        public string $status,
        public int $walkerCount,
        public int $minimumWalkers,
        public int $maximumWalkers,
        public int $openSpots,
        #[OA\Property(
            required: ['id', 'name', 'latitude', 'longitude'],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'latitude', type: ['number', 'null']),
                new OA\Property(property: 'longitude', type: ['number', 'null']),
            ],
            type: ['object', 'null'],
        )]
        public ?array $meetingPoint,
        public ?string $startNote,
        public ?string $cancelReason,
        public ?string $ownerId,
        #[OA\Property(items: new OA\Items(
            required: ['id', 'displayName', 'name', 'phone'],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'displayName', type: ['string', 'null']),
                new OA\Property(property: 'name', description: 'Null unless the reader coordinates or administers.', type: ['string', 'null']),
                new OA\Property(
                    property: 'phone',
                    description: 'Null for a reader who neither walks the round nor coordinates, without consent, or when none was filled in.',
                    type: ['string', 'null'],
                ),
            ],
            type: 'object',
        ))]
        public array $walkers,
        public int $inactiveWalkerCount,
        #[OA\Property(
            required: ['id', 'outcome', 'outcomeKind', 'note', 'authorId', 'authorDisplayName', 'reportedAt', 'channel'],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'outcome', type: 'string'),
                new OA\Property(property: 'outcomeKind', type: 'string', enum: ['nothing_to_report', 'remarks', 'incident']),
                new OA\Property(property: 'note', type: ['string', 'null']),
                new OA\Property(property: 'authorId', type: 'string', format: 'uuid'),
                new OA\Property(property: 'authorDisplayName', type: ['string', 'null']),
                new OA\Property(property: 'reportedAt', type: 'string'),
                new OA\Property(property: 'channel', type: ['string', 'null'], enum: ['web', 'api', 'mcp', 'cron', 'console', null]),
            ],
            type: ['object', 'null'],
        )]
        public ?array $report,
        #[OA\Property(items: new OA\Items(
            required: ['id', 'authorId', 'authorDisplayName', 'text', 'postedAt', 'channel'],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'authorId', type: 'string', format: 'uuid'),
                new OA\Property(property: 'authorDisplayName', type: ['string', 'null']),
                new OA\Property(property: 'text', type: 'string'),
                new OA\Property(property: 'postedAt', type: 'string'),
                new OA\Property(property: 'channel', type: ['string', 'null'], enum: ['web', 'api', 'mcp', 'cron', 'console', null]),
            ],
            type: 'object',
        ))]
        public array $comments,
        #[OA\Property(
            items: new OA\Items(type: 'string', enum: ['sign_up', 'withdraw', 'change', 'delete', 'cancel', 'report', 'comment']),
        )]
        public array $actions,
    ) {
    }
}
