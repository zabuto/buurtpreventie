<?php

declare(strict_types=1);

namespace App\Identity\UseCase\ListApiTokens;

final readonly class ListApiTokensOutput
{
    /**
     * @param list<array{id: string, name: string, scopes: list<string>, createdAt: string, expiresAt: string, lastUsedAt: string|null}> $tokens
     *     never the secret, which only the answer that created a token holds
     * @param bool $apiAccess false while the admin has tokens switched off: none works, and no new one can be made
     */
    public function __construct(
        public array $tokens,
        public bool $apiAccess,
    ) {
    }
}
