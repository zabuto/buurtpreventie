<?php

declare(strict_types=1);

namespace App\Tests\Frontend;

use App\Tests\Support\FrontendFiles;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Rule 6 of docs/architecture.md: the frontend calls only what the API describes. Every address stands in the table
 * ENDPOINTS of js/api.js, so a renamed route fails here and not on the phone of a walker.
 */
#[Group('integration')]
final class FrontendApiContractTest extends TestCase
{
    private const string DESCRIPTION = __DIR__ . '/../../src/Maintenance/Infrastructure/ApiDescription/openapi.json';
    private const string EXPLANATION = 'See docs/architecture.md#rule-6-frontend-and-openapi.';

    #[Test]
    public function every_endpoint_of_the_frontend_is_in_the_api_description(): void
    {
        $endpoints = $this->endpoints();

        $unknown = \array_values(\array_diff($endpoints, $this->operations()));

        $this->assertNotSame([], $endpoints);
        $this->assertSame([], $unknown, self::EXPLANATION);
    }

    /**
     * The manifest is the one address of the API outside the table: the browser itself fetches it.
     */
    #[Test]
    public function only_the_api_client_reaches_the_network(): void
    {
        $files = FrontendFiles::withExtension('js');
        // The texts are files of the frontend itself, and the notice for old browsers has a test of its own below.
        unset($files['js/api.js'], $files['js/i18n.js'], $files['unsupported.js']);

        $offenders = FrontendFiles::matching('#\bfetch\(|XMLHttpRequest|sendBeacon|api/v1#', $files);

        $this->assertSame([], $offenders, self::EXPLANATION);
    }

    /**
     * The notice for old browsers cannot use the table: it runs where js/api.js does not.
     */
    #[Test]
    public function the_notice_for_old_browsers_reads_only_what_the_api_description_has(): void
    {
        \preg_match_all('#\.\./(api/v1/[\w/-]+)#', FrontendFiles::withExtension('js')['unsupported.js'] ?? '', $matches);
        $addresses = \array_map(static fn(string $path): string => 'GET /' . $path, $matches[1]);

        $unknown = \array_values(\array_diff($addresses, $this->operations()));

        $this->assertNotSame([], $addresses);
        $this->assertSame([], $unknown, self::EXPLANATION);
    }

    /**
     * @return list<string> METHOD path, every parameter as {}
     */
    private function endpoints(): array
    {
        $script = FrontendFiles::withExtension('js')['js/api.js'] ?? '';
        $this->assertSame(1, \preg_match('/^const ENDPOINTS = \{\n(.*?)^\};$/ms', $script, $table), 'js/api.js lacks the table ENDPOINTS.');
        $rows = \explode("\n", \trim($table[1]));

        $endpoints = [];
        foreach ($rows as $row) {
            $this->assertSame(1, \preg_match("/^\s*\w+: \['(GET|POST|PUT|PATCH|DELETE)', '(\/[^']*)'\],$/", $row, $match), $row);
            $endpoints[] = $match[1] . ' ' . self::anonymous('/api/v1' . $match[2]);
        }

        return $endpoints;
    }

    /**
     * @return list<string>
     */
    private function operations(): array
    {
        /** @var array{paths: array<string, array<string, mixed>>} $description */
        $description = \json_decode((string) \file_get_contents(self::DESCRIPTION), true, flags: \JSON_THROW_ON_ERROR);

        $operations = [];
        foreach ($description['paths'] as $path => $methods) {
            foreach (\array_keys($methods) as $method) {
                $operations[] = \strtoupper($method) . ' ' . self::anonymous($path);
            }
        }

        return $operations;
    }

    private static function anonymous(string $path): string
    {
        return (string) \preg_replace('/\{\w+\}/', '{}', $path);
    }
}
