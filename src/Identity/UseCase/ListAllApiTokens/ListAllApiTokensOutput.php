<?php

declare(strict_types=1);

namespace App\Identity\UseCase\ListAllApiTokens;

use OpenApi\Attributes as OA;

final readonly class ListAllApiTokensOutput
{
    /**
     * @param list<array{id: string, memberId: string, member: string|null, name: string, scopes: list<string>, createdAt: string, expiresAt: string, lastUsedAt: string|null}> $tokens
     *     member is the display name, null for an erased member; never the secret or its hash
     */
    public function __construct(
        #[OA\Property(items: new OA\Items(
            required: ['id', 'memberId', 'member', 'name', 'scopes', 'createdAt', 'expiresAt', 'lastUsedAt'],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'memberId', type: 'string', format: 'uuid'),
                new OA\Property(property: 'member', description: 'The display name; null for an erased member.', type: ['string', 'null']),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'scopes', type: 'array', items: new OA\Items(type: 'string', enum: ['read', 'write', 'admin'])),
                new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'expiresAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'lastUsedAt', type: ['string', 'null'], format: 'date-time'),
            ],
            type: 'object',
        ))]
        public array $tokens,
    ) {
    }
}
