<?php

declare(strict_types=1);

namespace App\Tools\OpenApi;

/**
 * The paths security.yaml leaves open (access_control), anchored as there; OpenApiCoverageTest holds the two together.
 */
final readonly class PublicPath
{
    private const string PATTERN = '#^/api/v1/((health|docs\.json|config|manifest\.webmanifest)$|auth/|media/brand/)#';

    public static function matches(string $path): bool
    {
        return 1 === \preg_match(self::PATTERN, $path);
    }
}
