<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use App\Shared\Infrastructure\Http\JsonBody;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionAttribute;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Serializer\Attribute\Ignore;

/**
 * An endpoint that maps its body with the attribute of the framework also takes a form and XML, and answers success to a
 * misspelt field.
 */
#[Group('integration')]
final class JsonBodyTest extends TestCase
{
    /**
     * @return iterable<string, array{class-string<MapRequestPayload>}>
     */
    public static function bodies(): iterable
    {
        foreach (self::mappedBodies() as $controller => $body) {
            yield $controller => [$body->getName()];
        }
    }

    /**
     * @return iterable<string, array{class-string, string}>
     */
    public static function idsFromThePath(): iterable
    {
        foreach (self::mappedBodies() as $controller => $body) {
            /** @var array<class-string, array<string, string>> $defaults */
            $defaults = $body->newInstance()->serializationContext['default_constructor_arguments'] ?? [];
            foreach ($defaults as $input => $ids) {
                yield $controller => [$input, (string) \array_key_first($ids)];
            }
        }
    }

    /**
     * @param class-string<MapRequestPayload> $attribute
     */
    #[DataProvider('bodies')]
    #[Test]
    public function every_endpoint_with_a_body_takes_json_and_known_fields_only(string $attribute): void
    {
        $this->assertSame(JsonBody::class, $attribute);
    }

    /**
     * A body that names another item than the path would otherwise read success for the item it names.
     *
     * @param class-string $input
     */
    #[DataProvider('idsFromThePath')]
    #[Test]
    public function an_id_from_the_path_is_an_unknown_field_in_the_body(string $input, string $id): void
    {
        $this->assertCount(1, new ReflectionProperty($input, $id)->getAttributes(Ignore::class));
    }

    /**
     * @return array<string, ReflectionAttribute<MapRequestPayload>>
     */
    private static function mappedBodies(): array
    {
        $source = \dirname(__DIR__, 2) . '/src/';
        $files = \glob($source . '*/UseCase/*/*Controller.php');
        self::assertNotFalse($files);

        $bodies = [];
        foreach ($files as $file) {
            $controller = \str_replace([$source, '/', '.php'], ['App\\', '\\', ''], $file);
            $bodies[$controller] = self::bodyOf(ReflectionMethod::createFromMethodName($controller . '::__invoke'));
        }

        return \array_filter($bodies);
    }

    /**
     * @return ReflectionAttribute<MapRequestPayload>|null
     */
    private static function bodyOf(ReflectionMethod $endpoint): ?ReflectionAttribute
    {
        $attributes = \array_map(
            static fn(ReflectionParameter $parameter): array => $parameter->getAttributes(MapRequestPayload::class, ReflectionAttribute::IS_INSTANCEOF),
            $endpoint->getParameters(),
        );

        return \array_merge(...$attributes)[0] ?? null;
    }
}
