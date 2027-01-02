<?php

declare(strict_types=1);

namespace App\Audit\UseCase\GetRoundHistory;

use ArrayObject;
use OpenApi\Attributes as OA;

final readonly class GetRoundHistoryOutput
{
    /**
     * @param list<array{
     *     occurredAt: string,
     *     action: string,
     *     actor: string,
     *     actorId: string|null,
     *     actorName: string|null,
     *     channel: string,
     *     changes: ArrayObject<string, array{old: scalar|null, new: scalar|null}>,
     * }> $entries oldest first; actor is member, removed_member (erased, without a name) or system
     */
    public function __construct(
        #[OA\Property(items: new OA\Items(
            required: ['occurredAt', 'action', 'actor', 'actorId', 'actorName', 'channel', 'changes'],
            properties: [
                new OA\Property(property: 'occurredAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'action', type: 'string'),
                new OA\Property(
                    property: 'actor',
                    description: 'removed_member is an erased member, without a name.',
                    type: 'string',
                    enum: ['member', 'removed_member', 'system'],
                ),
                new OA\Property(property: 'actorId', type: ['string', 'null'], format: 'uuid'),
                new OA\Property(property: 'actorName', type: ['string', 'null']),
                new OA\Property(property: 'channel', type: 'string', enum: ['web', 'api', 'mcp', 'cron', 'console']),
                new OA\Property(
                    property: 'changes',
                    description: 'The old and new value per field.',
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
        public array $entries,
    ) {
    }
}
