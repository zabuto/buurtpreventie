<?php

declare(strict_types=1);

namespace App\Identity\UseCase\ListApiTokens;

use OpenApi\Attributes as OA;

final readonly class ListApiTokensOutput
{
    /**
     * @param list<array{id: string, name: string, scopes: list<string>, createdAt: string, expiresAt: string, lastUsedAt: string|null}> $tokens
     *     never the secret, which only the answer that created a token holds
     * @param bool $apiAccess false while the admin has tokens switched off: none works, and no new one can be made
     */
    public function __construct(
        #[OA\Property(items: new OA\Items(
            required: ['id', 'name', 'scopes', 'createdAt', 'expiresAt', 'lastUsedAt'],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'scopes', type: 'array', items: new OA\Items(type: 'string', enum: ['read', 'write', 'admin'])),
                new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'expiresAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'lastUsedAt', type: ['string', 'null'], format: 'date-time'),
            ],
            type: 'object',
        ))]
        public array $tokens,
        public bool $apiAccess,
    ) {
    }
}
