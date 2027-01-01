<?php

declare(strict_types=1);

namespace App\Tools\OpenApi;

use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use OpenApi\Analysis;
use OpenApi\Annotations as OA;
use OpenApi\Undefined;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Makes a schema accept the values the app sends and takes. An integer is a number too, so a oneOf with both refuses
 * every integer, and an enum refuses the null its own type allows.
 */
#[AutoconfigureTag('nelmio_api_doc.swagger.processor', ['priority' => -100])]
final readonly class ExactAnswersProcessor
{
    public function __invoke(Analysis $analysis): void
    {
        if (null !== $analysis->openapi) {
            self::correct($analysis->openapi);
        }
    }

    private static function correct(OA\AbstractAnnotation $annotation): void
    {
        if ($annotation instanceof OA\Schema) {
            self::dropIntegerNextToNumber($annotation);
            self::allowNullInEnum($annotation);
        }

        foreach (\get_object_vars($annotation) as $name => $value) {
            if (\str_starts_with((string) $name, '_')) {
                continue;
            }

            foreach (\is_array($value) ? $value : [$value] as $child) {
                if (!$child instanceof OA\AbstractAnnotation) {
                    continue;
                }

                self::correct($child);
            }
        }
    }

    private static function dropIntegerNextToNumber(OA\Schema $schema): void
    {
        if (Undefined::isDefault($schema->oneOf)) {
            return;
        }

        if (!\array_any($schema->oneOf, static fn(OA\Schema $option): bool => 'number' === $option->type)) {
            return;
        }

        $schema->oneOf = \array_values(\array_filter($schema->oneOf, static fn(OA\Schema $option): bool => 'integer' !== $option->type));
    }

    private static function allowNullInEnum(OA\Schema $schema): void
    {
        $values = $schema->enum;
        if (\is_array($values) && self::allowsNull($schema)) {
            Util::merge($schema, ['enum' => [...\array_filter($values, \is_scalar(...)), null]], overwrite: true);
        }
    }

    private static function allowsNull(OA\Schema $schema): bool
    {
        if (true === $schema->nullable || \in_array('null', (array) $schema->type, strict: true)) {
            return true;
        }

        return !Undefined::isDefault($schema->oneOf) && \array_any($schema->oneOf, static fn(OA\Schema $option): bool => 'null' === $option->type);
    }
}
