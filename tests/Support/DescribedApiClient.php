<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Override;
use PHPUnit\Framework\Assert;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Holds every answer it gets to the committed API description, so each endpoint test also proves that a client can
 * rely on the description.
 */
final class DescribedApiClient extends KernelBrowser
{
    private const string FILE = __DIR__ . '/../../src/Maintenance/Infrastructure/ApiDescription/openapi.json';

    private static ?OpenApiAnswers $answers = null;

    /**
     * @param Request $request
     */
    #[Override]
    protected function doRequest(object $request): Response
    {
        $response = parent::doRequest($request);
        self::$answers ??= OpenApiAnswers::fromJson((string) \file_get_contents(self::FILE));

        $mismatches = self::$answers->mismatches(
            $request->getMethod(),
            $request->getPathInfo(),
            $response->getStatusCode(),
            $response->headers->get('Content-Type') ?? '',
            (string) $response->getContent(),
        );
        Assert::assertSame([], $mismatches, \sprintf(
            '%s %s answers something else than openapi.json describes.',
            $request->getMethod(),
            $request->getPathInfo(),
        ));

        return $response;
    }
}
