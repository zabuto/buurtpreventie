<?php

declare(strict_types=1);

namespace App\Membership\UseCase\GetOwnProfile;

final readonly class GetOwnProfileOutput
{
    /**
     * @param list<string> $roles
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
        public bool $certified,
        public bool $mcpAllowed,
        public bool $recentlyAuthenticated,
    ) {
    }
}
