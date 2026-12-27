<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Mcp;

use App\Identity\Domain\ApiToken;
use App\Identity\Domain\TokenScope;
use App\Identity\Domain\TokenTerms;
use App\Tests\Identity\Fake\InMemoryApiTokenRepository;
use App\Tests\Support\McpTestCase;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use SensitiveParameter;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

#[Group('functional')]
final class McpGuardsTest extends McpTestCase
{
    // @mago-expect lint:no-literal-password - a made-up secret of a second token
    private const string OTHER_SECRET = 'bpt_fedcba9876543210fedcba9876543210fedcba9876543210fedcba9876543210'; // gitleaks:allow

    #[Test]
    public function it_refuses_the_61st_request_of_a_token_within_a_minute_and_says_when_to_retry(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());
        for ($request = 1; $request <= 60; ++$request) {
            self::post($browser);
            self::assertNotSame(429, $browser->getResponse()->getStatusCode(), \sprintf('Request %d was refused.', $request));
        }

        self::post($browser);

        self::assertResponseStatusCodeSame(429);
        self::assertSame('urn:buurtpreventie:problem:too_many_requests', self::json($browser)['type']);
        self::assertGreaterThan(0, (int) $browser->getResponse()->headers->get('Retry-After'));
    }

    #[Test]
    public function it_counts_the_requests_of_each_token_apart(): void
    {
        $browser = self::mcpBrowser();
        $jan = self::member();
        self::token($jan);
        self::service(InMemoryApiTokenRepository::class)->add(ApiToken::issue(
            $jan->id(),
            new TokenTerms('Inspector', [TokenScope::Read], new DateTimeImmutable('2027-11-01T00:00:00+00:00')),
            self::OTHER_SECRET,
            new DateTimeImmutable('2026-11-01T10:00:00+00:00'),
        ));
        for ($request = 1; $request <= 61; ++$request) {
            self::post($browser);
        }

        self::post($browser, self::OTHER_SECRET);

        self::assertNotSame(429, $browser->getResponse()->getStatusCode());
    }

    /**
     * One HTTP request may carry a list of up to a hundred messages, each a call of its own.
     */
    #[Test]
    public function it_counts_every_message_of_a_list_toward_the_limit(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());
        self::post($browser, content: '[' . \implode(',', \array_fill(0, 60, self::LIST_TOOLS)) . ']');
        self::assertNotSame(429, $browser->getResponse()->getStatusCode(), 'The list of 60 messages was refused.');

        self::post($browser);

        self::assertResponseStatusCodeSame(429);
    }

    /**
     * McpBodyLimit refuses such a body unread, so it counts as one call and its messages are not counted.
     */
    #[Test]
    public function it_counts_a_body_above_the_limit_as_one_call(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());
        self::post($browser, content: '[' . \implode(',', \array_fill(0, 61, self::LIST_TOOLS)) . \str_repeat(' ', 128 * 1024) . ']');
        self::assertResponseStatusCodeSame(413);

        self::post($browser);

        self::assertResponseIsSuccessful();
    }

    /**
     * The server keeps what a client says about itself in a file for an hour, whatever its size.
     */
    #[Test]
    public function it_refuses_a_body_far_larger_than_any_call_needs(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        self::openSession($browser, \str_repeat('a', 128 * 1024));

        self::assertResponseStatusCodeSame(413);
        self::assertSame('urn:buurtpreventie:problem:content_too_large', self::json($browser)['type']);
    }

    /**
     * The longest note, 5000 characters outside the Basic Multilingual Plane, takes twelve bytes each when a client
     * escapes them.
     */
    #[Test]
    public function it_takes_a_body_as_long_as_the_longest_note(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        self::openSession($browser, \str_repeat('\ud83d\ude00', 5000));

        self::assertResponseIsSuccessful();
    }

    /**
     * The server announces no changes, so an open stream would only keep a PHP process busy.
     */
    #[Test]
    public function it_ends_a_subscription_at_once(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());
        $start = \hrtime(true);

        self::post($browser, content: self::SUBSCRIBE, method: 'subscriptions/listen');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('"resultType":"complete"', $browser->getInternalResponse()->getContent());
        self::assertLessThan(5.0, (\hrtime(true) - $start) / 1e9);
    }

    /**
     * A page on another site that resolves its own name to this server reaches it under that name: DNS rebinding.
     */
    #[Test]
    public function it_refuses_a_request_for_another_host(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $browser->request('POST', 'https://attacker.example/mcp', server: self::headers(), content: self::LIST_TOOLS);

        self::assertResponseStatusCodeSame(403);
    }

    #[Test]
    public function it_refuses_a_request_from_a_page_of_another_origin(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $browser->request('POST', self::ENDPOINT, server: [...self::headers(), 'HTTP_ORIGIN' => 'https://attacker.example'], content: self::LIST_TOOLS);

        self::assertResponseStatusCodeSame(403);
    }

    #[Test]
    public function it_answers_a_request_for_its_own_host_without_an_origin(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $browser->request('POST', self::ENDPOINT, server: self::headers(), content: self::LIST_TOOLS);

        self::assertResponseIsSuccessful();
    }

    private const string LIST_TOOLS = '{"jsonrpc":"2.0","id":1,"method":"tools/list","params":{"_meta":{"io.modelcontextprotocol/protocolVersion":"2026-07-28","io.modelcontextprotocol/clientCapabilities":{}}}}';

    private const string SUBSCRIBE = '{"jsonrpc":"2.0","id":1,"method":"subscriptions/listen","params":{"notifications":{},"_meta":{"io.modelcontextprotocol/protocolVersion":"2026-07-28","io.modelcontextprotocol/clientCapabilities":{}}}}';

    /**
     * Sends the first message of a client of the handshake era, which names no protocol revision in a header.
     */
    private static function openSession(KernelBrowser $browser, string $escapedClientName): void
    {
        $browser->request(
            'POST',
            self::ENDPOINT,
            server: \array_diff_key(self::headers(), ['HTTP_MCP_PROTOCOL_VERSION' => true]),
            content: '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"'
                . $escapedClientName
                . '","version":"1.0"}}}',
        );
    }

    private static function post(
        KernelBrowser $browser,
        #[SensitiveParameter]
        string $secret = self::SECRET,
        string $content = self::LIST_TOOLS,
        string $method = 'tools/list',
    ): void {
        $browser->request('POST', self::ENDPOINT, server: [...self::headers($secret), 'HTTP_MCP_METHOD' => $method], content: $content);
    }

    /**
     * @return array<string, string>
     */
    private static function headers(#[SensitiveParameter] string $secret = self::SECRET): array
    {
        return [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $secret,
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
            'HTTP_MCP_PROTOCOL_VERSION' => '2026-07-28',
            'HTTP_MCP_METHOD' => 'tools/list',
        ];
    }
}
