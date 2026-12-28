<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\ChangeRound;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

#[AsController]
final readonly class ChangeRoundController
{
    public function __construct(
        private ChangeRoundHandler $handler,
    ) {
    }

    /**
     * The round comes from the path: the body needs no round id, and one it carries counts for nothing.
     */
    #[OA\Patch(summary: 'Changes the start, meeting point or start note of a round.')]
    #[Route('/rounds/{roundId}', name: 'patrol_change_round', requirements: ['roundId' => Requirement::UUID], methods: ['PATCH'])]
    #[OA\Response(response: 204, description: 'Changed.')]
    public function __invoke(
        string $roundId,
        #[MapRequestPayload(serializationContext: [
            'default_constructor_arguments' => [ChangeRound::class => ['roundId' => '00000000-0000-7000-8000-000000000000']],
        ])]
        ChangeRound $input,
    ): Response {
        ($this->handler)(new ChangeRound($roundId, $input->startsAt, $input->meetingPointId, $input->startNote));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
