<?php

declare(strict_types=1);

namespace App\Patrol\Infrastructure;

use App\Patrol\Domain\Round\RoundRepository;
use App\Shared\Domain\RoundDirectory;
use Override;

final readonly class RepositoryRoundDirectory implements RoundDirectory
{
    public function __construct(
        private RoundRepository $rounds,
    ) {
    }

    #[Override]
    public function startsOf(array $roundIds): array
    {
        $starts = [];
        foreach ($this->rounds->getMany($roundIds) as $round) {
            $starts[$round->id()->toRfc4122()] = $round->startsAt();
        }

        return $starts;
    }
}
