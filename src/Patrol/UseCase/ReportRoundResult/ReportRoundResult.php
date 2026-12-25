<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\ReportRoundResult;

use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReportRoundResult
{
    public function __construct(
        #[Ignore]
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $roundId,
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $outcomeId,
        #[Assert\Length(max: 5000)]
        public ?string $note = null,
    ) {
    }
}
