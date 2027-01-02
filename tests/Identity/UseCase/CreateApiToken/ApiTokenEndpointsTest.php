<?php

declare(strict_types=1);

namespace App\Tests\Identity\UseCase\CreateApiToken;

use App\Identity\Domain\ApiToken;
use App\Identity\Domain\TokenScope;
use App\Identity\Domain\TokenTerms;
use App\Settings\Domain\Setting;
use App\Shared\Domain\Role;
use App\Tests\Identity\Fake\InMemoryApiTokenRepository;
use App\Tests\Identity\Infrastructure\Security\PasswordLoginTestCase;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use SensitiveParameter;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Uid\Uuid;

/**
 * Creating, listing and revoking one's own API tokens, which only a browser session does.
 */
#[Group('functional')]
final class ApiTokenEndpointsTest extends PasswordLoginTestCase
{
    // @mago-expect lint:no-literal-password - the secret FixedSecretGenerator hands out
    private const string NEW_SECRET = 'bpt_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    // @mago-expect lint:no-literal-password - a made-up secret of a token the test stores
    private const string OTHER_SECRET = 'bpt_fedcba9876543210fedcba9876543210fedcba9876543210fedcba9876543210'; // gitleaks:allow

    private const array NEW_TOKEN = ['name' => 'Agenda', 'scopes' => ['read'], 'expiresAt' => '2027-02-14T10:00:00+01:00'];

    #[Test]
    public function it_creates_a_token_in_a_recent_session_and_shows_its_secret_once(): void
    {
        $client = self::loggedIn();

        $client->jsonRequest('POST', '/api/v1/me/tokens', self::NEW_TOKEN);

        self::assertResponseStatusCodeSame(201);
        $answer = self::json($client);
        $this->assertSame(self::NEW_SECRET, $answer['token'] ?? null);
        $this->assertIsString($answer['id'] ?? null);
    }

    #[Test]
    public function it_lets_the_new_token_in(): void
    {
        $client = self::loggedIn();
        $client->jsonRequest('POST', '/api/v1/me/tokens', self::NEW_TOKEN);

        $client->request('GET', '/api/v1/_probe-identity', server: ['HTTP_AUTHORIZATION' => 'Bearer ' . self::NEW_SECRET]);

        $this->assertSame('api', self::json($client)['channel'] ?? null);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function tokenNames(): iterable
    {
        yield 'a name with a version' => ['Node.js script 2.0', 201];
        yield 'a second line' => ["Agenda\nCall us", 422];
        yield 'a line separator' => ["Agenda\u{2028}Call us", 422];
        yield 'text that reverses' => ["Agenda\u{202E}txt", 422];
        yield 'a web address' => ['See HTTPS://example.org', 422];
        yield 'a web address without a scheme' => ['See Www.example.org', 422];
    }

    /**
     * The mail about a new token carries its name, which must not look like a text of the app or hold a link.
     */
    #[DataProvider('tokenNames')]
    #[Test]
    public function it_takes_a_name_of_one_line_without_a_web_address(string $name, int $status): void
    {
        $client = self::loggedIn();

        $client->jsonRequest('POST', '/api/v1/me/tokens', ['name' => $name] + self::NEW_TOKEN);

        self::assertResponseStatusCodeSame($status);
    }

    #[Test]
    public function it_says_that_a_name_holds_no_web_address(): void
    {
        $client = self::loggedIn();

        $client->jsonRequest('POST', '/api/v1/me/tokens', ['name' => 'See www.example.org'] + self::NEW_TOKEN, ['HTTP_ACCEPT_LANGUAGE' => 'nl']);

        $this->assertSame([['field' => 'name', 'message' => 'Gebruik een naam van één regel, zonder webadres.']], self::json($client)['violations'] ?? null);
    }

    #[Test]
    public function it_never_shows_the_secret_in_the_list(): void
    {
        $client = self::loggedIn();
        $client->jsonRequest('POST', '/api/v1/me/tokens', self::NEW_TOKEN);

        $client->request('GET', '/api/v1/me/tokens');

        self::assertResponseIsSuccessful();
        $this->assertSame(['Agenda'], self::listedNames($client));
        $this->assertStringNotContainsString(\substr(self::NEW_SECRET, 4), (string) $client->getResponse()->getContent());
    }

    #[Test]
    public function it_refuses_a_new_token_in_a_session_that_is_not_recent(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->jsonRequest('POST', '/api/v1/me/tokens', self::NEW_TOKEN);

        self::assertResponseStatusCodeSame(403);
        $this->assertSame('urn:buurtpreventie:problem:reauthentication_required', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_refuses_a_new_token_with_a_409_while_api_tokens_are_switched_off(): void
    {
        $client = self::loggedIn();
        self::switchApiTokensOff();

        $client->jsonRequest('POST', '/api/v1/me/tokens', self::NEW_TOKEN);

        self::assertResponseStatusCodeSame(409);
        $this->assertSame('urn:buurtpreventie:problem:api_tokens_disabled', self::json($client)['type'] ?? null);
    }

    /**
     * After a leak the admin switches API tokens off, and that is when a member needs to revoke their own.
     */
    #[Test]
    public function it_lists_and_revokes_an_own_token_while_api_tokens_are_switched_off(): void
    {
        $client = self::loggedIn();
        $client->jsonRequest('POST', '/api/v1/me/tokens', self::NEW_TOKEN);
        $id = self::json($client)['id'] ?? null;
        $this->assertIsString($id);
        self::switchApiTokensOff();

        $client->request('GET', '/api/v1/me/tokens');
        $listed = self::listedNames($client);
        $client->request('DELETE', '/api/v1/me/tokens/' . $id);

        $this->assertSame(['Agenda'], $listed);
        self::assertResponseStatusCodeSame(204);
        $this->assertNotNull(self::service(InMemoryApiTokenRepository::class)->get(Uuid::fromString($id))->revokedAt());
    }

    #[Test]
    public function it_refuses_an_expiry_more_than_365_days_ahead(): void
    {
        $client = self::loggedIn();

        $client->jsonRequest('POST', '/api/v1/me/tokens', [...self::NEW_TOKEN, 'expiresAt' => '2027-11-16T11:00:01+01:00']);

        self::assertResponseStatusCodeSame(422);
        $this->assertSame('urn:buurtpreventie:problem:invalid_token_expiry', self::json($client)['type'] ?? null);
        $this->assertSame('Choose a date within a year.', self::json($client)['title'] ?? null);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function blankNames(): iterable
    {
        yield 'spaces' => ['   '];
        yield 'tab and newline' => ["\t\n"];
    }

    /**
     * The name is trimmed when it is stored, so a blank one would leave a token without a name in the list, the
     * audit log and the mail about it.
     */
    #[DataProvider('blankNames')]
    #[Test]
    public function it_refuses_a_name_that_is_blank_once_trimmed(string $name): void
    {
        $client = self::loggedIn();

        $client->jsonRequest('POST', '/api/v1/me/tokens', [...self::NEW_TOKEN, 'name' => $name]);

        self::assertResponseStatusCodeSame(422);
        $this->assertSame('urn:buurtpreventie:problem:invalid_input', self::json($client)['type'] ?? null);
        $client->request('GET', '/api/v1/me/tokens');
        $this->assertSame([], self::listedNames($client));
    }

    #[Test]
    public function it_refuses_a_token_without_an_expiry(): void
    {
        $client = self::loggedIn();

        $client->jsonRequest('POST', '/api/v1/me/tokens', ['name' => 'Agenda', 'scopes' => ['read']]);

        self::assertResponseStatusCodeSame(422);
        $this->assertSame('urn:buurtpreventie:problem:invalid_input', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_revokes_an_own_token_which_then_lets_nobody_in(): void
    {
        $client = self::loggedIn();
        $client->jsonRequest('POST', '/api/v1/me/tokens', self::NEW_TOKEN);
        $id = self::json($client)['id'] ?? null;
        $this->assertIsString($id);

        $client->request('DELETE', '/api/v1/me/tokens/' . $id);

        self::assertResponseStatusCodeSame(204);
        $client->request('GET', '/api/v1/_probe-identity', server: ['HTTP_AUTHORIZATION' => 'Bearer ' . self::NEW_SECRET]);
        self::assertResponseStatusCodeSame(401);
    }

    #[Test]
    public function it_refuses_to_revoke_a_token_of_another_member(): void
    {
        $client = self::loggedIn();
        $piet = self::memberWithPassword('piet@example.org', 'Piet de Vries', 'Piet V.');
        $token = self::storedToken($piet->id()->toRfc4122(), self::OTHER_SECRET, [TokenScope::Read]);

        $client->request('DELETE', '/api/v1/me/tokens/' . $token->id()->toRfc4122());

        self::assertResponseStatusCodeSame(403);
        $this->assertNull($token->revokedAt());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function tokenManagementRequests(): iterable
    {
        yield 'listing' => ['GET', '/api/v1/me/tokens'];
        yield 'creating' => ['POST', '/api/v1/me/tokens'];
        yield 'revoking' => ['DELETE', '/api/v1/me/tokens/0193a3c0-0000-7000-8000-000000000001'];
        yield 'listing by an encoded path' => ['GET', '/api/v1/me/%74okens'];
        yield 'revoking by an encoded path' => ['DELETE', '/api/v1/me/%74okens/0193a3c0-0000-7000-8000-000000000001'];
        yield 'listing the tokens of every member' => ['GET', '/api/v1/admin/api-tokens'];
        yield 'listing the tokens of every member by an encoded path' => ['GET', '/api/v1/admin/api%2Dtokens'];
        yield 'revoking every token of a member' => ['POST', '/api/v1/admin/members/0193a3c0-0000-7000-8000-000000000001/api-tokens/revoke'];
    }

    /**
     * A leaked token could otherwise make a token of its own, or revoke the token its owner needs. The token has every
     * scope and its member every right, so only the guard refuses.
     */
    #[DataProvider('tokenManagementRequests')]
    #[Test]
    public function it_refuses_every_request_with_an_api_token(string $method, string $path): void
    {
        $client = self::client();
        $jan = self::memberWithPassword();
        $jan->changeRoles([Role::Admin]);
        self::storedToken($jan->id()->toRfc4122(), self::OTHER_SECRET, [TokenScope::Read, TokenScope::Write, TokenScope::Admin]);

        $client->jsonRequest($method, $path, self::NEW_TOKEN, ['HTTP_AUTHORIZATION' => 'Bearer ' . self::OTHER_SECRET]);

        self::assertResponseStatusCodeSame(403);
        $this->assertSame('urn:buurtpreventie:problem:browser_only', self::json($client)['type'] ?? null);
    }

    private static function switchApiTokensOff(): void
    {
        self::service(InMemorySettingRepository::class)->add(Setting::of('integrations.api_access', '0'));
    }

    private static function loggedIn(): KernelBrowser
    {
        $client = self::client();
        self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD);
        self::assertResponseStatusCodeSame(204);

        return $client;
    }

    /**
     * @param list<TokenScope> $scopes
     */
    private static function storedToken(string $memberId, #[SensitiveParameter] string $secret, array $scopes): ApiToken
    {
        $token = ApiToken::issue(
            Uuid::fromString($memberId),
            new TokenTerms('Script', $scopes, new DateTimeImmutable('2027-01-01T00:00:00+00:00')),
            $secret,
            new DateTimeImmutable('2026-11-01T10:00:00+00:00'),
        );
        self::service(InMemoryApiTokenRepository::class)->add($token);

        return $token;
    }

    /**
     * @return list<string>
     */
    private static function listedNames(KernelBrowser $client): array
    {
        /** @var array{tokens: list<array{name: string}>} $list */
        $list = self::json($client);

        return \array_column($list['tokens'], 'name');
    }
}
