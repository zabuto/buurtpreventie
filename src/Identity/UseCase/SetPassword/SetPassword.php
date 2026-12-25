<?php

declare(strict_types=1);

namespace App\Identity\UseCase\SetPassword;

use App\Identity\Domain\PasswordHasher;
use OpenApi\Attributes as OA;
use SensitiveParameter;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class SetPassword
{
    public function __construct(
        #[OA\Property(
            description: 'At least 15 characters. Refused as password_too_weak when it is on the list of common '
                . 'passwords, holds the name of the member or the part of the e-mail address before the @ (capitals and spaces '
                . 'do not count), or is too simple. A few unrelated words, such as "fiets lamp regen", pass.',
        )]
        #[Assert\Length(min: 15)]
        #[Assert\Length(max: PasswordHasher::MAX_PASSWORD_BYTES, countUnit: Assert\Length::COUNT_BYTES)]
        #[SensitiveParameter]
        public string $password,
        /** Empty for the member acting; a request body cannot name another member. */
        #[Ignore]
        #[Assert\NotBlank(allowNull: true)]
        #[Assert\Uuid]
        public ?string $memberId = null,
    ) {
    }
}
