<?php

declare(strict_types=1);

namespace App\Membership\UseCase\InviteMember;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[AsController]
final readonly class InviteMemberController
{
    public function __construct(
        private InviteMemberHandler $handler,
    ) {
    }

    /**
     * The secret is in the answer only for an admin with a recent login inviting a member who never logged in, to pass on
     * by hand when no email arrives; the frontend builds the link from it.
     */
    #[OA\Post(summary: 'Sends a member an invitation by email.')]
    #[Route('/admin/members/{memberId}/invitation', name: 'membership_invite_member', requirements: ['memberId' => Requirement::UUID], methods: ['POST'])]
    #[OA\Response(
        response: 201,
        description: 'Sent; the secret only for an admin with a recent login inviting a member who never logged in, otherwise null.',
        content: new OA\JsonContent(ref: new Model(type: InviteMemberOutput::class)),
    )]
    public function __invoke(string $memberId): JsonResponse
    {
        return new JsonResponse(($this->handler)(new InviteMember($memberId)), Response::HTTP_CREATED);
    }
}
