<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Override;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class HttpsRequired extends AccessDeniedHttpException implements NamedProblem
{
    #[Override]
    public function problemCode(): string
    {
        return 'https_required';
    }
}
