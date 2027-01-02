<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ListMembers;

use OpenApi\Attributes as OA;

final readonly class ListMembersOutput
{
    /**
     * @param list<array{
     *     id: string,
     *     email: string|null,
     *     name: string|null,
     *     displayName: string|null,
     *     phone: string|null,
     *     address: string|null,
     *     roles: list<string>,
     *     active: bool,
     *     certified: bool,
     *     consentContactShare: bool,
     *     notifyOpenRounds: bool,
     *     mcpAllowed: bool,
     * }> $members by display name, deactivated members included
     */
    public function __construct(
        #[OA\Property(items: new OA\Items(
            required: [
                'id',
                'email',
                'name',
                'displayName',
                'phone',
                'address',
                'roles',
                'active',
                'certified',
                'consentContactShare',
                'notifyOpenRounds',
                'mcpAllowed',
            ],
            properties: [
                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                new OA\Property(property: 'email', type: ['string', 'null']),
                new OA\Property(property: 'name', type: ['string', 'null']),
                new OA\Property(property: 'displayName', type: ['string', 'null']),
                new OA\Property(property: 'phone', type: ['string', 'null']),
                new OA\Property(property: 'address', type: ['string', 'null']),
                new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string', enum: ['admin', 'analyst', 'coordinator', 'walker'])),
                new OA\Property(property: 'active', type: 'boolean'),
                new OA\Property(property: 'certified', type: 'boolean'),
                new OA\Property(property: 'consentContactShare', type: 'boolean'),
                new OA\Property(property: 'notifyOpenRounds', type: 'boolean'),
                new OA\Property(property: 'mcpAllowed', type: 'boolean'),
            ],
            type: 'object',
        ))]
        public array $members,
    ) {
    }
}
