<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Attribute;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

/**
 * Maps a JSON body on the input of a use case. Another format gets 415, as the API description says, and a field the
 * input lacks gets 422: a client that misspells a field would otherwise read success while nothing changed.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class JsonBody extends MapRequestPayload
{
    /**
     * @param array<string, mixed> $serializationContext
     */
    public function __construct(array $serializationContext = [])
    {
        parent::__construct(acceptFormat: 'json', serializationContext: [...$serializationContext, 'allow_extra_attributes' => false]);
    }
}
