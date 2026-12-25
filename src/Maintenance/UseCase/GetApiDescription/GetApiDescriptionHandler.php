<?php

declare(strict_types=1);

namespace App\Maintenance\UseCase\GetApiDescription;

use App\Maintenance\Domain\ApiDescription;
use App\Shared\Domain\ReadAction;
use JsonException;
use stdClass;

/**
 * Public endpoint. The paths in the description start at the root of a host, so for an app in a folder the description
 * names that folder as its server; without it a client calls paths that do not exist.
 */
#[ReadAction]
final readonly class GetApiDescriptionHandler
{
    public function __construct(
        private ApiDescription $description,
    ) {
    }

    /**
     * @throws JsonException
     */
    public function __invoke(GetApiDescription $input): GetApiDescriptionOutput
    {
        $json = $this->description->json();
        if (null === $input->serverUrl) {
            return new GetApiDescriptionOutput($json);
        }

        // Objects, not arrays: an empty object would come out as an empty list.
        /** @var stdClass $document */
        $document = \json_decode($json, associative: false, flags: \JSON_THROW_ON_ERROR);
        $document->servers = [['url' => $input->serverUrl]];

        return new GetApiDescriptionOutput(\json_encode($document, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES));
    }
}
