<?php

declare(strict_types=1);

namespace App\Identity\UseCase\EraseAccount;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class EraseAccount
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $memberId,
    ) {
    }
}
