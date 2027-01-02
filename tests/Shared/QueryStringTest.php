<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use App\Shared\Domain\Role;
use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use ReflectionAttribute;
use ReflectionMethod;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The attribute of the framework drops a parameter the input lacks, so a misspelt filter reads as a list without it.
 */
#[Group('functional')]
final class QueryStringTest extends ApiTestCase
{
    private const string VALID = 'from=2026-11-01T00:00:00Z&to=2026-12-01T00:00:00Z';
    private const array WITH_A_PERIOD = ['/rounds', '/reports', '/reports/summary', '/stats'];

    /**
     * @return iterable<string, array{string}>
     */
    public static function endpointsWithAQuery(): iterable
    {
        $source = \dirname(__DIR__, 2) . '/src/';
        $files = \glob($source . '*/UseCase/*/*Controller.php');
        self::assertNotFalse($files);

        foreach ($files as $file) {
            $controller = \str_replace([$source, '/', '.php'], ['App\\', '\\', ''], $file);
            $endpoint = ReflectionMethod::createFromMethodName($controller . '::__invoke');
            foreach ($endpoint->getParameters() as $parameter) {
                if ([] === $parameter->getAttributes(MapQueryString::class, ReflectionAttribute::IS_INSTANCEOF)) {
                    continue;
                }

                $path = $endpoint->getAttributes(Route::class)[0]->newInstance()->path;
                self::assertIsString($path);
                yield $path => [$path];
            }
        }
    }

    #[DataProvider('endpointsWithAQuery')]
    #[Test]
    public function every_endpoint_with_a_query_refuses_a_parameter_it_does_not_have(string $path): void
    {
        $client = self::createClient();
        self::actingAs($client, Role::Admin, Role::Walker, Role::Coordinator, Role::Analyst);
        $valid = \in_array($path, self::WITH_A_PERIOD, strict: true) ? self::VALID . '&' : '';

        $client->request('GET', '/api/v1' . $path . '?' . $valid . 'stauts=cancelled');

        self::assertResponseStatusCodeSame(422);
        $this->assertSame([['field' => 'stauts', 'message' => 'This field was not expected.']], self::json($client)['violations'] ?? null);
    }

    #[Test]
    public function the_switch_for_every_entry_is_no_parameter_of_the_audit_log(): void
    {
        $client = self::createClient();
        self::actingAs($client, Role::Admin);

        $client->request('GET', '/api/v1/admin/audit?allEntries=1');

        self::assertResponseStatusCodeSame(422);
    }
}
