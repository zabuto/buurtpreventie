<?php

declare(strict_types=1);

namespace App\Tools\OpenApi;

use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use OpenApi\Analysis;
use OpenApi\Annotations as OA;
use OpenApi\Undefined;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Gives every operation of the description the problem answers (RFC 9457) it can give, from what the operation is:
 * a protected path can refuse who asks, any change can come from another site, a path with an id can find nothing,
 * input can be invalid or unreadable, a change can meet a state that forbids it. A processor, not a describer: Nelmio
 * adds request bodies and query parameters in its own processors, after every describer. An answer documented by hand
 * stays as it is.
 */
#[AutoconfigureTag('nelmio_api_doc.swagger.processor', ['priority' => -100])]
final readonly class ProblemResponsesProcessor
{
    private const string OTHER_SITE = 'The request comes from another website.';

    private const array DESCRIPTIONS = [
        400 => 'The body is missing or is not JSON.',
        401 => 'Not logged in; a refused API token gets this answer without a body.',
        403 => 'The role or token scope does not allow it, or the action needs a recent login (reauthentication_required).',
        404 => 'Nothing found under this id.',
        409 => 'The current state forbids it; type names the rule.',
        413 => 'The body is larger than 128 KiB.',
        415 => 'The body is sent as something else than JSON; the login endpoints answer 400 to that.',
        422 => 'The input is invalid; violations names each field, or type names the rule.',
        429 => 'The API token is over its limit; Retry-After says when to try again. A browser session has no limit.',
    ];

    public function __invoke(Analysis $analysis): void
    {
        $paths = $analysis->openapi?->paths;
        if (null === $paths || Undefined::isDefault($paths)) {
            return;
        }

        foreach ($paths as $pathItem) {
            foreach (['get', 'post', 'put', 'patch', 'delete'] as $method) {
                /** @var OA\Operation|string $operation the marker of swagger-php for a method the path lacks */
                $operation = $pathItem->{$method};
                if (!$operation instanceof OA\Operation) {
                    continue;
                }

                foreach (self::statuses($pathItem->path, $method, $operation) as $status) {
                    self::describe(
                        $operation,
                        $status,
                        403 === $status && PublicPath::matches($pathItem->path) ? self::OTHER_SITE : self::DESCRIPTIONS[$status],
                    );
                }
            }
        }
    }

    /**
     * @return list<key-of<self::DESCRIPTIONS>>
     */
    private static function statuses(string $path, string $method, OA\Operation $operation): array
    {
        $protected = !PublicPath::matches($path);
        $changes = 'get' !== $method;
        $takesJson = OperationInput::isJsonFor($operation);

        return \array_keys(\array_filter([
            400 => $takesJson,
            401 => $protected,
            403 => $protected || $changes,
            404 => \str_contains($path, '{'),
            409 => $protected && $changes,
            413 => $takesJson,
            415 => $takesJson,
            422 => OperationInput::isTakenBy($operation),
            429 => $protected,
        ]));
    }

    private static function describe(OA\Operation $operation, int $status, string $description): void
    {
        $response = self::documented($operation, $status) ?? Util::getIndexedCollectionItem($operation, OA\Response::class, (string) $status);
        if (!Undefined::isDefault($response->description)) {
            return;
        }

        $response->description = $description;
        $mediaType = Util::getIndexedCollectionItem($response, OA\MediaType::class, 'application/problem+json');
        Util::getChild($mediaType, OA\Schema::class)->ref = '#/components/schemas/Problem';
    }

    /**
     * An answer an attribute documents carries its status as an integer, which the lookup of Nelmio, comparing
     * strictly with the string, would miss and then add a second time.
     */
    private static function documented(OA\Operation $operation, int $status): ?OA\Response
    {
        if (Undefined::isDefault($operation->responses)) {
            return null;
        }

        return \array_find($operation->responses, static fn(OA\Response $response): bool => (string) $response->response === (string) $status);
    }
}
