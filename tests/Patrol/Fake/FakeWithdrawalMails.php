<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Fake;

use App\Patrol\Domain\Round\WithdrawalMails;
use Override;
use Symfony\Component\Uid\Uuid;

final class FakeWithdrawalMails implements WithdrawalMails
{
    /** @var list<array{Uuid, Uuid}> round and walker of each claim */
    public private(set) array $claimed = [];

    public function __construct(
        private readonly bool $hasFreeTurn = true,
    ) {
    }

    #[Override]
    public function claim(Uuid $roundId, Uuid $walkerId): bool
    {
        $this->claimed[] = [$roundId, $walkerId];

        return $this->hasFreeTurn;
    }
}
