<?php

declare(strict_types=1);

namespace App\Membership\UseCase\GetOwnProfile;

use OpenApi\Attributes as OA;

final readonly class GetOwnProfileOutput
{
    /**
     * @param list<string> $roles
     * @param string|null $language null for a member who has none, such as before the first login
     * @param bool $recentlyAuthenticated whether a sensitive action goes ahead without POST /auth/confirm first;
     *                                    never with an API token
     */
    public function __construct(
        public string $id,
        public ?string $email,
        public ?string $name,
        public ?string $displayName,
        public ?string $phone,
        public ?string $address,
        public array $roles,
        public bool $consentContactShare,
        public bool $notifyOpenRounds,
        #[OA\Property(enum: ['nl', 'en', null])]
        public ?string $language,
        public bool $certified,
        public bool $mcpAllowed,
        public bool $recentlyAuthenticated,
    ) {
    }
}
