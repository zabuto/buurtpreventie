<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ChangeLanguage;

use App\Shared\Domain\Language;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ChangeLanguage
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $memberId,
        #[Assert\Choice(callback: [Language::class, 'values'])]
        public string $language,
    ) {
    }
}
