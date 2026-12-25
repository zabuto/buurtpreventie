<?php

declare(strict_types=1);

namespace App\Maintenance\Infrastructure\ApiDescription;

use App\Maintenance\Domain\ApiDescription;
use LogicException;
use Override;

/**
 * The description in openapi.json next to this class. "composer openapi" builds it from the routes, inputs and outputs
 * with a development dependency, so an installation serves it without the libraries that read them.
 */
final readonly class CommittedApiDescription implements ApiDescription
{
    private const string FILE = __DIR__ . '/openapi.json';

    /**
     * @throws LogicException when the file is missing
     */
    #[Override]
    public function json(): string
    {
        $json = \is_file(self::FILE) ? \file_get_contents(self::FILE) : false;
        if (false === $json) {
            throw new LogicException(\sprintf('The API description is missing at %s.', self::FILE));
        }

        return $json;
    }
}
