<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use App\Shared\Domain\AccessDenied;
use App\Tests\Support\ApiTestCase;
use App\Tests\Support\Probe\ProblemProbeController;
use App\Tests\Support\RecordingLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[Group('functional')]
final class ProblemResponderTest extends ApiTestCase
{
    private const array DUTCH = ['HTTP_ACCEPT_LANGUAGE' => 'nl-NL,nl;q=0.9'];

    #[Test]
    public function it_answers_a_state_conflict_with_409_and_the_code_of_the_rule(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/conflict', server: self::DUTCH);

        self::assertResponseStatusCodeSame(409);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        $this->assertSame(
            ['type' => 'urn:buurtpreventie:problem:round_is_full', 'title' => 'Deze ronde is vol.', 'status' => 409],
            self::json($client),
        );
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function refusals(): iterable
    {
        yield 'a conflict' => ['conflict', 409];
        yield 'an invalid value' => ['invalid', 422];
        yield 'an unknown item' => ['not-found', 404];
        yield 'a request for a recent login' => ['not-recent', 403];
    }

    /**
     * Symfony logs an exception it does not know as critical, with its trace, which buries the real failures.
     */
    #[DataProvider('refusals')]
    #[Test]
    public function it_logs_a_refusal_as_information_only(string $probe, int $status): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/' . $probe);

        self::assertResponseStatusCodeSame($status);
        $levels = \array_column(self::service(RecordingLogger::class)->records, 'level');
        $this->assertSame([], \array_values(\array_intersect($levels, ['error', 'critical', 'alert', 'emergency'])));
    }

    /**
     * The production log starts at notice, and an attempt at an action a role does not allow must show there.
     */
    #[Test]
    public function it_logs_a_refusal_by_the_voters_as_a_notice(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/denied');

        $this->assertSame(
            ['notice'],
            \array_values(\array_unique(\array_column(
                \array_filter(
                    self::service(RecordingLogger::class)->records,
                    static fn(array $record): bool => ($record['context']['exception'] ?? null) instanceof AccessDenied,
                ),
                'level',
            ))),
        );
    }

    #[Test]
    public function it_answers_an_invalid_value_with_422(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/invalid');

        self::assertResponseStatusCodeSame(422);
        $this->assertSame('urn:buurtpreventie:problem:start_in_past', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_answers_an_unknown_item_with_404(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/not-found');

        self::assertResponseStatusCodeSame(404);
        $this->assertSame('urn:buurtpreventie:problem:not_found', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_answers_a_refusal_by_the_voters_with_403(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/denied');

        self::assertResponseStatusCodeSame(403);
        $this->assertSame('urn:buurtpreventie:problem:access_denied', self::json($client)['type'] ?? null);
    }

    /**
     * The frontend asks for the password or a new code on this code, and retries.
     */
    #[Test]
    public function it_answers_an_action_that_needs_a_recent_login_with_403_and_a_code_of_its_own(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/not-recent');

        self::assertResponseStatusCodeSame(403);
        $this->assertSame(
            [
                'type' => 'urn:buurtpreventie:problem:reauthentication_required',
                'title' => 'Confirm it is you: enter your password, or log in again with a code.',
                'status' => 403,
            ],
            self::json($client),
        );
    }

    #[Test]
    public function it_lists_each_invalid_field_with_its_message(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('POST', '/api/v1/_probe', server: [...self::DUTCH, 'CONTENT_TYPE' => 'application/json'], content: '{"name":""}');

        self::assertResponseStatusCodeSame(422);
        $this->assertSame(
            [
                'type' => 'urn:buurtpreventie:problem:invalid_input',
                'title' => 'Niet alle gegevens kloppen.',
                'status' => 422,
                'violations' => [['field' => 'name', 'message' => 'Deze waarde mag niet leeg zijn.']],
            ],
            self::json($client),
        );
    }

    #[Test]
    public function it_names_each_field_that_the_input_lacks(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request(
            'POST',
            '/api/v1/_probe',
            server: [...self::DUTCH, 'CONTENT_TYPE' => 'application/json'],
            content: '{"name":"Jan","nmae":"Jan","age":7}',
        );

        self::assertResponseStatusCodeSame(422);
        $this->assertSame(
            [
                'type' => 'urn:buurtpreventie:problem:invalid_input',
                'title' => 'Niet alle gegevens kloppen.',
                'status' => 422,
                'violations' => [
                    ['field' => 'nmae', 'message' => 'Dit veld werd niet verwacht.'],
                    ['field' => 'age', 'message' => 'Dit veld werd niet verwacht.'],
                ],
            ],
            self::json($client),
        );
    }

    /**
     * @return iterable<string, array{type: string, body: string}>
     */
    public static function bodiesInAnotherFormat(): iterable
    {
        yield 'a form' => ['type' => 'application/x-www-form-urlencoded', 'body' => 'name=Jan'];
        yield 'XML' => ['type' => 'application/xml', 'body' => '<input><name>Jan</name></input>'];
    }

    #[DataProvider('bodiesInAnotherFormat')]
    #[Test]
    public function it_answers_a_body_in_another_format_with_415(string $type, string $body): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('POST', '/api/v1/_probe', server: ['CONTENT_TYPE' => $type], content: $body);

        self::assertResponseStatusCodeSame(415);
        $this->assertSame('urn:buurtpreventie:problem:unsupported_media_type', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_answers_unreadable_json_with_400(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('POST', '/api/v1/_probe', server: ['CONTENT_TYPE' => 'application/json'], content: '{"name":');

        self::assertResponseStatusCodeSame(400);
        $this->assertSame('urn:buurtpreventie:problem:bad_request', self::json($client)['type'] ?? null);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unknownAddresses(): iterable
    {
        yield 'plain' => ['/api/v1/nothing-here'];
        yield 'encoded' => ['/%61pi/v1/nothing-here'];
        yield 'below the MCP server' => ['/mcp/nothing-here'];
    }

    #[DataProvider('unknownAddresses')]
    #[Test]
    public function it_answers_an_unknown_address_with_404(string $path): void
    {
        $client = self::createClient();

        $client->request('GET', $path);

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
    }

    /**
     * @return iterable<string, array{string, string, array<string, string>, array{type: string, title: string, status: int}}>
     */
    public static function routerFailures(): iterable
    {
        yield 'an unknown address in English' => [
            'GET',
            '/api/v1/nothing-here',
            [],
            ['type' => 'urn:buurtpreventie:problem:not_found', 'title' => 'This does not exist.', 'status' => 404],
        ];
        yield 'an unknown address in Dutch' => [
            'GET',
            '/api/v1/nothing-here',
            self::DUTCH,
            ['type' => 'urn:buurtpreventie:problem:not_found', 'title' => 'Dit bestaat niet.', 'status' => 404],
        ];
        yield 'a wrong method in English' => [
            'DELETE',
            '/api/v1/health',
            [],
            ['type' => 'urn:buurtpreventie:problem:method_not_allowed', 'title' => 'This cannot be done at this address.', 'status' => 405],
        ];
    }

    /**
     * The router fails before Symfony's locale listener has read Accept-Language.
     *
     * @param array<string, string> $server
     * @param array{type: string, title: string, status: int} $expected
     */
    #[DataProvider('routerFailures')]
    #[Test]
    public function it_titles_a_failure_of_the_router_in_the_client_s_language(string $method, string $path, array $server, array $expected): void
    {
        $client = self::createClient();

        $client->request($method, $path, server: $server);

        $this->assertSame($expected, self::json($client));
    }

    #[Test]
    public function it_answers_a_wrong_method_with_405_and_keeps_the_allowed_methods(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('DELETE', '/api/v1/_probe');

        self::assertResponseStatusCodeSame(405);
        self::assertResponseHeaderSame('Allow', 'POST');
        $this->assertSame('urn:buurtpreventie:problem:method_not_allowed', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_answers_too_many_attempts_with_429_and_keeps_retry_after(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/throttled');

        self::assertResponseStatusCodeSame(429);
        self::assertResponseHeaderSame('Retry-After', '60');
        $this->assertSame('urn:buurtpreventie:problem:too_many_requests', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_answers_an_unexpected_failure_with_500_without_its_detail(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/unexpected', server: self::DUTCH);

        self::assertResponseStatusCodeSame(500);
        $this->assertSame(
            ['type' => 'urn:buurtpreventie:problem:internal_error', 'title' => 'Er ging iets mis. Probeer het later opnieuw.', 'status' => 500],
            self::json($client),
        );
        $this->assertStringNotContainsString(ProblemProbeController::UNEXPECTED_DETAIL, (string) $client->getResponse()->getContent());
    }

    #[Test]
    public function it_answers_in_english_when_the_client_asks_for_it(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/conflict', server: ['HTTP_ACCEPT_LANGUAGE' => 'en-GB,en;q=0.8']);

        $this->assertSame('This round is full.', self::json($client)['title'] ?? null);
    }

    #[Test]
    public function it_answers_in_dutch_for_a_language_it_does_not_have(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/conflict', server: ['HTTP_ACCEPT_LANGUAGE' => 'fr-FR']);

        $this->assertSame('Deze ronde is vol.', self::json($client)['title'] ?? null);
    }

    #[Test]
    public function it_answers_in_dutch_when_the_client_names_no_language(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/_probe/conflict', server: ['HTTP_ACCEPT_LANGUAGE' => '']);

        $this->assertSame('Deze ronde is vol.', self::json($client)['title'] ?? null);
    }

    #[Test]
    public function it_answers_a_request_without_a_session_with_401_before_the_endpoint_runs(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/v1/_probe/conflict');

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        $this->assertSame(
            ['type' => 'urn:buurtpreventie:problem:unauthorized', 'title' => 'You are not logged in.', 'status' => 401],
            self::json($client),
        );
    }

    #[Test]
    public function it_leaves_errors_outside_the_api_alone(): void
    {
        $client = self::createClient();

        $client->request('GET', '/nothing-here');

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderNotSame('Content-Type', 'application/problem+json');
    }
}
