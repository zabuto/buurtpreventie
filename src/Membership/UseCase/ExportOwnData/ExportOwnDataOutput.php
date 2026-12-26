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
     * @param array{id: string, email: string|null, name: string|null, displayName: string|null, phone: string|null, address: string|null, roles: list<string>, consentContactShare: bool, notifyOpenRounds: bool, certified: bool, mcpAllowed: bool} $profile
     *     as GetOwnProfileOutput gives it, without the state of the session
     * @param list<array{occurredAt: string, action: string, subjectType: string, subjectId: string|null, channel: string, changes: ArrayObject<string, array{old: scalar|null, new: scalar|null}>}> $activity
     *     every entry, newest first, as ListOwnActivityOutput gives them
     */
    public function __construct(
        public string $exportedAt,
        #[OA\Property(description: 'The profile as GET /me gives it, without recentlyAuthenticated.', type: 'object')]
        public array $profile,
        public GetOwnAccountOutput $account,
        public ExportOwnPatrolDataOutput $patrol,
        public ListApiTokensOutput $tokens,
        public array $activity,
    ) {
    }
}
