<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Attribute;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;

/**
 * Maps the query string on the input of a use case. A parameter the input lacks gets 422, as a field of a JSON body
 * does: a client that misspells a filter would otherwise read a list without it as the answer to its question.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final class QueryString extends MapQueryString
{
    public function __construct()
    {
        parent::__construct(
            serializationContext: ['allow_extra_attributes' => false],
            validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
