<?php

declare(strict_types=1);

namespace App\Tests\Maintenance\UseCase\GetApiDescription;

use App\Maintenance\Domain\ApiDescription;
use App\Maintenance\UseCase\GetApiDescription\GetApiDescription;
use App\Maintenance\UseCase\GetApiDescription\GetApiDescriptionHandler;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class GetApiDescriptionHandlerTest extends TestCase
{
    #[Test]
    public function it_gives_the_description_unchanged_for_an_app_at_the_root_of_its_host(): void
    {
        $handler = self::handler('{"openapi": "3.1.0"}');

        $output = $handler(new GetApiDescription());

        $this->assertSame('{"openapi": "3.1.0"}', $output->json);
    }

    #[Test]
    public function it_names_the_folder_of_the_app_as_the_server(): void
    {
        $handler = self::handler('{"openapi":"3.1.0"}');

        $output = $handler(new GetApiDescription(serverUrl: 'https://example.org/buurt'));

        $this->assertSame('{"openapi":"3.1.0","servers":[{"url":"https://example.org/buurt"}]}', $output->json);
    }

    /**
     * OpenAPI refuses a list where it expects an object, such as an empty schema.
     */
    #[Test]
    public function it_keeps_an_empty_object_an_object_when_it_names_the_server(): void
    {
        $handler = self::handler('{"components":{}}');

        $output = $handler(new GetApiDescription(serverUrl: 'https://example.org/buurt'));

        $this->assertStringContainsString('"components":{}', $output->json);
    }

    private static function handler(string $json): GetApiDescriptionHandler
    {
        return new GetApiDescriptionHandler(new readonly class($json) implements ApiDescription {
            public function __construct(
                private string $json,
            ) {
            }

            #[Override]
            public function json(): string
            {
                return $this->json;
            }
        });
    }
}
