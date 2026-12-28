<?php

declare(strict_types=1);

namespace App\Tools\OpenApi;

use OpenApi\Annotations as OA;
use OpenApi\Undefined;

/**
 * What an operation of the description takes from a client: a body or query parameters.
 */
final readonly class OperationInput
{
    public static function isTakenBy(OA\Operation $operation): bool
    {
        if (!Undefined::isDefault($operation->requestBody)) {
            return true;
        }

        if (Undefined::isDefault($operation->parameters)) {
            return false;
        }

        return \array_any($operation->parameters, static fn(OA\Parameter $parameter): bool => 'query' === $parameter->in);
    }

    public static function isJsonFor(OA\Operation $operation): bool
    {
        $content = Undefined::isDefault($operation->requestBody) ? [] : $operation->requestBody->content;

        return (
            \is_array($content)
                && \array_any(
                    $content,
                    static fn(OA\AbstractAnnotation $type): bool => $type instanceof OA\MediaType && 'application/json' === $type->mediaType,
                )
        );
    }
}
