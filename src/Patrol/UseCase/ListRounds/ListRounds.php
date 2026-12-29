<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\ListRounds;

use App\Patrol\Domain\Round\RoundStatus;
use App\Shared\Domain\LocalTime;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ListRounds
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\DateTime(format: \DATE_ATOM)]
        #[Assert\Regex(LocalTime::USABLE_MOMENT, htmlPattern: '')]
        public string $from,
        #[Assert\NotBlank]
        #[Assert\DateTime(format: \DATE_ATOM)]
        #[Assert\Regex(LocalTime::USABLE_MOMENT, htmlPattern: '')]
        public string $to,
        #[Assert\Choice(callback: [RoundStatus::class, 'values'])]
        public ?string $status = null,
    ) {
    }
}
