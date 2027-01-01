<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use App\Shared\Domain\Role;
use App\Tests\Settings\Fake\TestImages;
use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * What one request can make the app hold in memory: the size of its body, and the number of failures in the answer.
 */
#[Group('functional')]
final class RequestLimitsTest extends ApiTestCase
{
    private const int MOST_BYTES = 128 * 1024;

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function bodiesOfAVisitor(): iterable
    {
        yield 'an input a controller maps' => ['/api/v1/auth/login-code', '{"email": "jan@example.org"}'];
        yield 'a login the firewall reads' => ['/api/v1/auth/login', '{"email": "jan@example.org", "password": "x"}'];
    }

    #[DataProvider('bodiesOfAVisitor')]
    #[Test]
    public function it_refuses_a_body_above_128_kib_and_takes_one_of_that_size(string $path, string $json): void
    {
        $client = self::createClient();

        self::post($client, $path, \str_pad($json, self::MOST_BYTES));
        $atTheLimit = $client->getResponse()->getStatusCode();
        self::post($client, $path, \str_pad($json, self::MOST_BYTES + 1));

        $this->assertNotSame(413, $atTheLimit);
        self::assertResponseStatusCodeSame(413);
        $this->assertSame('urn:buurtpreventie:problem:content_too_large', self::json($client)['type']);
    }

    #[Test]
    public function it_takes_an_image_that_is_larger(): void
    {
        $client = self::createClient();
        self::actingAs($client, Role::Admin);

        $client->request('PUT', '/api/v1/admin/settings/images/logo', content: \str_pad(TestImages::png(300, 100), self::MOST_BYTES + 1, "\0"));

        self::assertResponseStatusCodeSame(204);
    }

    #[Test]
    public function it_names_at_most_fifty_unknown_fields(): void
    {
        $client = self::createClient();
        $fields = [];
        for ($i = 0; $i < 60; ++$i) {
            $fields['field' . $i] = 1;
        }

        self::post($client, '/api/v1/auth/login-code', \json_encode(['email' => 'jan@example.org', ...$fields], \JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(422);
        /** @var list<array{field: string}> $violations */
        $violations = self::json($client)['violations'] ?? [];
        $this->assertSame([50, 'field0', 'field49'], [\count($violations), $violations[0]['field'] ?? null, $violations[49]['field'] ?? null]);
    }

    /**
     * @return iterable<string, array{string, string, array<string, mixed>, string, int}>
     */
    public static function lists(): iterable
    {
        $member = ['email' => 'piet@example.org', 'name' => 'Piet Smith', 'displayName' => 'Piet S.'];

        yield 'scopes of a token' => ['POST', '/api/v1/me/tokens', ['name' => 'Script', 'expiresAt' => '2026-12-01T00:00:00+00:00'], 'scopes', 3];
        yield 'roles of a new member' => ['POST', '/api/v1/admin/members', $member, 'roles', 4];
        yield 'roles of a member' => ['PUT', '/api/v1/admin/members/0193a3c0-0000-7000-8000-000000000003/roles', [], 'roles', 4];
        yield 'roles on MCP' => ['PATCH', '/api/v1/admin/settings', [], 'mcpRoles', 4];
        yield 'contact links' => ['PATCH', '/api/v1/admin/settings', [], 'contactLinks', 5];
    }

    /**
     * Input is checked before the role, so any member reaches these lists: one failure stands for a list that is too
     * long, instead of one per item.
     *
     * @param array<string, mixed> $others
     * @param positive-int $most
     */
    #[DataProvider('lists')]
    #[Test]
    public function it_answers_one_failure_for_a_list_longer_than_it_can_be(string $method, string $path, array $others, string $field, int $most): void
    {
        $client = self::createClient();
        $client->disableReboot();
        self::actingAs($client, Role::Walker);

        $fields = [];
        foreach ([$most, $most + 1] as $length) {
            $client->jsonRequest($method, $path, [...$others, $field => \array_fill(0, $length, 'x')]);
            self::assertResponseStatusCodeSame(422);
            /** @var list<array{field: string}> $violations */
            $violations = self::json($client)['violations'] ?? [];
            $fields[] = \array_column($violations, 'field');
        }

        $items = \array_map(static fn(int $item): string => \sprintf('%s[%d]', $field, $item), \range(0, $most - 1));
        $this->assertSame([$items, [$field]], $fields);
    }

    private static function post(KernelBrowser $client, string $path, string $content): void
    {
        $client->request('POST', $path, server: ['CONTENT_TYPE' => 'application/json'], content: $content);
    }
}
