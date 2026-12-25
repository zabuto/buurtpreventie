<?php

declare(strict_types=1);

namespace App\Tools\OpenApi;

use OpenApi\Analysis;
use OpenApi\Annotations as OA;
use OpenApi\Undefined;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Tells which operations need no login, and which take a browser session but no API token. Every other operation
 * takes either, which the description says once for the whole API. A requirement described by hand stays as it is.
 */
#[AutoconfigureTag('nelmio_api_doc.swagger.processor', ['priority' => -100])]
final readonly class SecurityRequirementsProcessor
{
    /**
     * The paths TokenManagementGuard refuses to an API token; OpenApiSecurityTest lists their operations.
     */
    private const string SESSION_ONLY_PATH = '#^/api/v1/(me/tokens|admin/api-tokens|admin/members/[^/]+/api-tokens)(/|$)#';

    public function __invoke(Analysis $analysis): void
    {
        $paths = $analysis->openapi?->paths;
        if (null === $paths || Undefined::isDefault($paths)) {
            return;
        }

        foreach ($paths as $pathItem) {
            $security = self::requirement($pathItem->path);
            if (null === $security) {
                continue;
            }

            foreach (['get', 'post', 'put', 'patch', 'delete'] as $method) {
                /** @var OA\Operation|string $operation the marker of swagger-php for a method the path lacks */
                $operation = $pathItem->{$method};
                if ($operation instanceof OA\Operation && Undefined::isDefault($operation->security)) {
                    $operation->security = $security;
                }
            }
        }
    }

    /**
     * @return list<array<string, list<string>>>|null null for a path that takes a session or a token
     */
    private static function requirement(string $path): ?array
    {
        return match (true) {
            PublicPath::matches($path) => [],
            1 === \preg_match(self::SESSION_ONLY_PATH, $path) => [['session' => []]],
            default => null,
        };
    }
}
