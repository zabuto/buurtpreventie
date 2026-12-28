<?php

declare(strict_types=1);

namespace App\Tests\Support;

use JsonException;
use stdClass;
use UnexpectedValueException;

/**
 * Holds an answer of the API to the OpenAPI description: its status, media type and JSON body.
 */
final readonly class OpenApiAnswers
{
    /**
     * A refused API token gets this status without a body, which the description can only say in words.
     */
    private const int UNAUTHORIZED = 401;

    private function __construct(
        private stdClass $document,
        private OpenApiSchemas $schemas,
    ) {
    }

    /**
     * @throws JsonException
     */
    public static function fromJson(string $json): self
    {
        $document = \json_decode($json, flags: \JSON_THROW_ON_ERROR);
        if (!$document instanceof stdClass) {
            throw new UnexpectedValueException('An OpenAPI description is a JSON object.');
        }

        return new self($document, OpenApiSchemas::fromDocument($document));
    }

    /**
     * @return list<string> what does not fit; none for a request outside the description
     */
    public function mismatches(string $method, string $path, int $status, string $mediaType, string $body): array
    {
        $template = $this->template($method, $path);
        if (null === $template) {
            return [];
        }

        $at = ['paths', $template, \strtolower($method), 'responses', (string) $status];
        $response = JsonTree::find($this->document, ...$at);
        if (null === $response) {
            return [\sprintf('The description has no status %d.', $status)];
        }

        if (self::UNAUTHORIZED === $status && '' === $body) {
            return [];
        }

        $content = JsonTree::members($response, 'content');
        if ([] === $content) {
            return '' === $body ? [] : [\sprintf('The description has no body for status %d.', $status)];
        }

        $type = \strtolower(\trim(\explode(';', $mediaType)[0]));
        if (!\array_key_exists($type, $content)) {
            return [\sprintf('The description has no media type "%s" for status %d.', $type, $status)];
        }

        return \str_ends_with($type, 'json') ? $this->schemas->mismatches([...$at, 'content', $type, 'schema'], $body) : [];
    }

    /**
     * The path of the description that takes this request. One without a parameter goes first, as in the router.
     */
    private function template(string $method, string $path): ?string
    {
        $templates = [];
        foreach (JsonTree::members($this->document, 'paths') as $template => $item) {
            $pattern = \preg_replace('#\\\\\{[^/]+?\\\\\}#', '[^/]+', \preg_quote((string) $template, '#'));
            if (null !== JsonTree::find($item, \strtolower($method)) && 1 === \preg_match('#^' . $pattern . '$#D', $path)) {
                $templates[] = (string) $template;
            }
        }

        \usort($templates, static fn(string $a, string $b): int => \substr_count($a, '{') <=> \substr_count($b, '{'));

        return $templates[0] ?? null;
    }
}
