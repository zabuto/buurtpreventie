<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ChangeMemberRoles;

use App\Shared\Domain\Role;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ChangeMemberRoles
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        #[Ignore]
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $memberId,
        #[OA\Property(items: new OA\Items(type: 'string', enum: ['admin', 'analyst', 'coordinator', 'walker']))]
        #[Assert\Sequentially([
            new Assert\Count(max: 4),
            new Assert\All([new Assert\NotNull(), new Assert\Choice(callback: [Role::class, 'values'])]),
        ])]
        public array $roles,
    ) {
    }
}
