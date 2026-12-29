<?php

declare(strict_types=1);

namespace App\Tests\Support;

use JsonException;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use stdClass;

/**
 * Validates a JSON body against a schema of an OpenAPI description. A field the schema lacks is a mismatch too,
 * except in a problem, which may add members of its own (RFC 9457).
 */
final readonly class OpenApiSchemas
{
    private const string ID = 'https://api.example.org/openapi.json';

    private const string PROBLEM = 'Problem';

    private const int MAXIMUM_ERRORS = 20;

    private function __construct(
        private Validator $validator,
    ) {
    }

    public static function fromDocument(stdClass $document): self
    {
        foreach (JsonTree::members($document, 'components', 'schemas') as $name => $schema) {
            if (self::PROBLEM === $name) {
                continue;
            }

            self::refuseOtherFields($schema);
        }

        $validator = new Validator();
        $validator->setMaxErrors(self::MAXIMUM_ERRORS);
        $validator->resolver()?->registerRaw($document, self::ID);

        return new self($validator);
    }

    /**
     * @param list<string> $schema the keys that lead to the schema of the body
     *
     * @return list<string> what does not fit, each with its place in the body
     */
    public function mismatches(array $schema, string $body): array
    {
        try {
            $data = \json_decode($body, flags: \JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            return ['The body is not JSON: ' . $exception->getMessage()];
        }

        $error = $this->validator->validate($data, self::ID . '#' . JsonTree::pointer(...$schema))->error();
        if (null === $error) {
            return [];
        }

        $mismatches = [];
        /** @var array<string, list<string>> $messages */
        $messages = new ErrorFormatter()->format($error);
        foreach ($messages as $place => $texts) {
            $mismatches[] = $place . ': ' . \implode(' ', $texts);
        }

        return $mismatches;
    }

    /**
     * JSON Schema allows any field a schema does not name; here such a field is one the description forgot. The generator
     * writes the items of a list as named fields that also allow any other, so that permission goes as well.
     */
    private static function refuseOtherFields(mixed $node): void
    {
        if ($node instanceof stdClass) {
            if (($node->properties ?? null) instanceof stdClass) {
                $node->additionalProperties = false;
            }

            $node = \get_object_vars($node);
        }

        if (\is_array($node)) {
            \array_walk($node, self::refuseOtherFields(...));
        }
    }
}
