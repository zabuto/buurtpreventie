<?php

declare(strict_types=1);

namespace App\Audit\UseCase\ListOwnActivity;

use ArrayObject;
use OpenApi\Attributes as OA;

final readonly class ListOwnActivityOutput
{
    /**
     * @param list<array{occurredAt: string, action: string, subjectType: string, subjectId: string|null, roundStartsAt: string|null, channel: string, changes: ArrayObject<string, array{old: scalar|null, new: scalar|null}>}> $entries
     *     subject id and changes are left out when the subject is another member; the start of the round is null for a
     *     deleted round and for an entry about anything else
     * @param string|null $next the value of `before` for the next page, null on the last page
     */
    public function __construct(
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
        public array $entries,
        #[OA\Property(description: 'Send this as before for the next page; null on the last page.')]
        public ?string $next,
    ) {
    }
}
