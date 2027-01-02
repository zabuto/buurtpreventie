<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ExportOwnData;

use App\Identity\UseCase\GetOwnAccount\GetOwnAccountOutput;
use App\Identity\UseCase\ListApiTokens\ListApiTokensOutput;
use App\Patrol\UseCase\ExportOwnPatrolData\ExportOwnPatrolDataOutput;
use ArrayObject;
use OpenApi\Attributes as OA;

final readonly class ExportOwnDataOutput
{
    /**
     * @param array{id: string, email: string|null, name: string|null, displayName: string|null, phone: string|null, address: string|null, roles: list<string>, consentContactShare: bool, notifyOpenRounds: bool, language: string|null, certified: bool, mcpAllowed: bool} $profile
     *     as GetOwnProfileOutput gives it, without the state of the session
     * @param ListApiTokensOutput|null $tokens the tokens that are not revoked; null for a request with an API token
     * @param list<array{occurredAt: string, action: string, subjectType: string, subjectId: string|null, roundStartsAt: string|null, channel: string, changes: ArrayObject<string, array{old: scalar|null, new: scalar|null}>}> $activity
     *     the newest 10,000 entries, newest first, as ListOwnActivityOutput gives them
     * @param bool $activityComplete false when the member has more entries, which GET /me/activity gives
     */
    public function __construct(
        public string $exportedAt,
        #[OA\Property(
            description: 'The profile as GET /me gives it, without recentlyAuthenticated.',
            required: [
                'id',
                'email',
                'name',
                'displayName',
                'phone',
                'address',
                'roles',
                'consentContactShare',
                'notifyOpenRounds',
                'language',
                'certified',
                'mcpAllowed',
            ],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'email', type: ['string', 'null']),
                new OA\Property(property: 'name', type: ['string', 'null']),
                new OA\Property(property: 'displayName', type: ['string', 'null']),
                new OA\Property(property: 'phone', type: ['string', 'null']),
                new OA\Property(property: 'address', type: ['string', 'null']),
                new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string')),
                new OA\Property(property: 'consentContactShare', type: 'boolean'),
                new OA\Property(property: 'notifyOpenRounds', type: 'boolean'),
                new OA\Property(property: 'language', type: ['string', 'null'], enum: ['nl', 'en', null]),
                new OA\Property(property: 'certified', type: 'boolean'),
                new OA\Property(property: 'mcpAllowed', type: 'boolean'),
            ],
            type: 'object',
        )]
        public array $profile,
        public GetOwnAccountOutput $account,
        public ExportOwnPatrolDataOutput $patrol,
        public ?ListApiTokensOutput $tokens,
        #[OA\Property(items: new OA\Items(
            required: ['occurredAt', 'action', 'subjectType', 'subjectId', 'roundStartsAt', 'channel', 'changes'],
            properties: [
                new OA\Property(property: 'occurredAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'action', type: 'string'),
                new OA\Property(property: 'subjectType', type: 'string'),
                new OA\Property(property: 'subjectId', description: 'Null when the subject is another member.', type: ['string', 'null'], format: 'uuid'),
                new OA\Property(
                    property: 'roundStartsAt',
                    description: 'When the round starts; null for a deleted round and for an entry that is not about a round.',
                    type: ['string', 'null'],
                    format: 'date-time',
                ),
                new OA\Property(property: 'channel', type: 'string', enum: ['web', 'api', 'mcp', 'cron', 'console']),
                new OA\Property(
                    property: 'changes',
                    description: 'The old and new value per field; empty when the subject is another member.',
                    type: 'object',
                    additionalProperties: new OA\AdditionalProperties(
                        required: ['old', 'new'],
                        properties: [
                            new OA\Property(property: 'old', type: ['string', 'number', 'boolean', 'null']),
                            new OA\Property(property: 'new', type: ['string', 'number', 'boolean', 'null']),
                        ],
                        type: 'object',
                    ),
                ),
            ],
            type: 'object',
        ))]
        public array $activity,
        public bool $activityComplete,
    ) {
    }
}
