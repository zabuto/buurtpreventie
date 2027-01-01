<?php

declare(strict_types=1);

namespace App\Tests\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OpenApiAnswersTest extends TestCase
{
    private const string DESCRIPTION = <<<'JSON'
        {
          "openapi": "3.1.0",
          "paths": {
            "/api/v1/rounds/{roundId}": {
              "get": {
                "responses": {
                  "200": {"content": {"application/json": {"schema": {"$ref": "#/components/schemas/Round"}}}},
                  "401": {"content": {"application/problem+json": {"schema": {"$ref": "#/components/schemas/Problem"}}}},
                  "404": {"content": {"application/problem+json": {"schema": {"$ref": "#/components/schemas/Problem"}}}}
                }
              },
              "delete": {"responses": {"204": {"description": "Deleted"}}}
            },
            "/api/v1/rounds/mine": {
              "get": {"responses": {"200": {"content": {"application/json": {"schema": {"type": "array", "items": {"type": "string"}}}}}}}
            },
            "/api/v1/log": {
              "get": {"responses": {"200": {"content": {"text/csv": {"schema": {"type": "string"}}}}}}
            }
          },
          "components": {
            "schemas": {
              "Round": {
                "type": "object",
                "required": ["id", "walkers"],
                "properties": {
                  "id": {"type": "string", "format": "uuid"},
                  "startNote": {"type": "string"},
                  "walkers": {"type": "array", "items": {"$ref": "#/components/schemas/Walker"}}
                }
              },
              "Walker": {
                "type": "object",
                "required": ["name"],
                "properties": {"name": {"type": "string"}},
                "additionalProperties": {"type": "string"}
              },
              "Problem": {"type": "object", "required": ["title"], "properties": {"title": {"type": "string"}}}
            }
          }
        }
        JSON;

    private const string ID = '0193f5b2-7c1e-7d3a-9f00-000000000001';

    #[Test]
    #[DataProvider('answersThatFit')]
    public function it_accepts_an_answer_that_fits(string $method, string $path, int $status, string $mediaType, string $body): void
    {
        $answers = OpenApiAnswers::fromJson(self::DESCRIPTION);

        $mismatches = $answers->mismatches($method, $path, $status, $mediaType, $body);

        $this->assertSame([], $mismatches);
    }

    /**
     * @return iterable<string, array{string, string, int, string, string}>
     */
    public static function answersThatFit(): iterable
    {
        $round = '/api/v1/rounds/' . self::ID;

        yield 'every field' => ['GET', $round, 200, 'application/json', '{"id":"' . self::ID . '","startNote":"Gate","walkers":[{"name":"Robin"}]}'];
        yield 'without an optional field' => ['GET', $round, 200, 'application/json', '{"id":"' . self::ID . '","walkers":[]}'];
        yield 'a charset next to the media type' => ['GET', $round, 200, 'application/json; charset=utf-8', '{"id":"' . self::ID . '","walkers":[]}'];
        yield 'a problem with a member of its own' => ['GET', $round, 404, 'application/problem+json', '{"title":"Not found","existingId":"x"}'];
        yield 'a refused API token' => ['GET', $round, 401, 'text/html; charset=utf-8', ''];
        yield 'no body' => ['DELETE', $round, 204, '', ''];
        yield 'a body that is not JSON' => ['GET', '/api/v1/log', 200, 'text/csv; charset=utf-8', 'a,b'];
        yield 'a fixed path before one with a parameter' => ['GET', '/api/v1/rounds/mine', 200, 'application/json', '["x"]'];
        yield 'a path the description lacks' => ['GET', '/api/v1/nothing', 404, 'application/problem+json', '{}'];
        yield 'a method the description lacks' => ['PUT', $round, 405, 'application/problem+json', '{}'];
    }

    #[Test]
    #[DataProvider('answersThatDoNotFit')]
    public function it_names_where_an_answer_does_not_fit(string $method, int $status, string $mediaType, string $body, string $mismatch): void
    {
        $answers = OpenApiAnswers::fromJson(self::DESCRIPTION);

        $mismatches = $answers->mismatches($method, '/api/v1/rounds/' . self::ID, $status, $mediaType, $body);

        $this->assertCount(1, $mismatches);
        $this->assertStringContainsString($mismatch, $mismatches[0]);
    }

    /**
     * @return iterable<string, array{string, int, string, string, string}>
     */
    public static function answersThatDoNotFit(): iterable
    {
        yield 'null in a field that is always filled' => ['GET', 200, 'application/json', '{"id":null,"walkers":[]}', '/id'];
        yield 'a required field is missing' => ['GET', 200, 'application/json', '{"id":"' . self::ID . '"}', 'walkers'];
        yield 'a field the description lacks' => ['GET', 200, 'application/json', '{"id":"' . self::ID . '","walkers":[],"phone":"x"}', 'phone'];
        yield 'a field deeper in the answer' => [
            'GET',
            200,
            'application/json',
            '{"id":"' . self::ID . '","walkers":[{"name":"Robin","email":"x"}]}',
            '/walkers/0',
        ];
        yield 'an object where a list belongs' => ['GET', 200, 'application/json', '{"id":"' . self::ID . '","walkers":{}}', '/walkers'];
        yield 'another format' => ['GET', 200, 'application/json', '{"id":"7","walkers":[]}', '/id'];
        yield 'a status the description lacks' => ['GET', 409, 'application/problem+json', '{"title":"x"}', '409'];
        yield 'a media type the description lacks' => ['GET', 200, 'text/html', '<p>', 'text/html'];
        yield 'a body where none belongs' => ['DELETE', 204, 'application/json', '{}', '204'];
        yield 'no body where one belongs' => ['GET', 404, 'application/problem+json', '', 'JSON'];
        yield 'a body that does not parse' => ['GET', 200, 'application/json', '{', 'JSON'];
    }
}
