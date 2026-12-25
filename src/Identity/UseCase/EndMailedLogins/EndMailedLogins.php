<?php

declare(strict_types=1);

namespace App\Identity\UseCase\EndMailedLogins;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class EndMailedLogins
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $memberId,
    ) {
    }
}
