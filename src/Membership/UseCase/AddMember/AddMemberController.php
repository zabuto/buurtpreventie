<?php

declare(strict_types=1);

namespace App\Membership\UseCase\AddMember;

use App\Shared\Infrastructure\Http\JsonBody;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class AddMemberController
{
    public function __construct(
        private AddMemberHandler $handler,
    ) {
    }

    #[OA\Post(summary: 'Adds a member.')]
    #[Route('/admin/members', name: 'membership_add_member', methods: ['POST'])]
    #[OA\Response(
        response: 201,
        description: 'The id of the new member.',
        content: new OA\JsonContent(ref: new Model(type: AddMemberOutput::class)),
    )]
    public function __invoke(#[JsonBody] AddMember $input): JsonResponse
    {
        return new JsonResponse(($this->handler)($input), Response::HTTP_CREATED);
    }
}
