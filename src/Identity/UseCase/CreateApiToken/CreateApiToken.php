<?php

declare(strict_types=1);

namespace App\Identity\UseCase\CreateApiToken;

use App\Identity\Domain\TokenScope;
use App\Shared\Domain\LocalTime;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateApiToken
{
    /**
     * @param list<string> $scopes
     */
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 100)]
        public string $name,
        #[OA\Property(items: new OA\Items(type: 'string', enum: ['read', 'write', 'admin']))]
        #[Assert\Sequentially([
            new Assert\Count(min: 1, max: 3),
            new Assert\All([new Assert\NotNull(), new Assert\Choice(callback: [TokenScope::class, 'values'])]),
        ])]
        public array $scopes,
        /** At most 365 days ahead. */
        #[Assert\NotBlank]
        #[Assert\DateTime(format: \DATE_ATOM)]
        #[Assert\Regex(LocalTime::USABLE_MOMENT, htmlPattern: '')]
        public string $expiresAt,
        /** Empty for the member acting; a request body cannot name another member. */
        #[Ignore]
        #[Assert\NotBlank(allowNull: true)]
        #[Assert\Uuid]
        public ?string $memberId = null,
    ) {
    }
}
