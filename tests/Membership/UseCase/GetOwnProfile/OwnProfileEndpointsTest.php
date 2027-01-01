<?php

declare(strict_types=1);

namespace App\Tests\Membership\UseCase\GetOwnProfile;

use App\Shared\Domain\Language;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * GET and PATCH /me: the member reads their own profile and changes what is theirs to change.
 */
#[Group('functional')]
final class OwnProfileEndpointsTest extends ApiTestCase
{
    #[Test]
    public function it_shows_the_profile_of_the_member_logged_in(): void
    {
        $client = self::createClient();
        $member = self::actingAs($client);

        $client->request('GET', '/api/v1/me');

        self::assertResponseIsSuccessful();
        $this->assertSame(
            [
                'id' => $member->id()->toRfc4122(),
                'email' => 'ingelogd@example.org',
                'name' => 'Ingelogd Lid',
                'displayName' => 'Ingelogd L.',
                'phone' => '06 1234 5678',
                'address' => 'Dorpsstraat 1',
                'roles' => ['walker'],
                'consentContactShare' => false,
                'notifyOpenRounds' => false,
                'language' => null,
                'certified' => false,
                'mcpAllowed' => false,
                'recentlyAuthenticated' => false,
            ],
            self::json($client),
        );
    }

    #[Test]
    public function it_refuses_a_visitor_who_is_not_logged_in(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/v1/me');

        self::assertResponseStatusCodeSame(401);
    }

    #[Test]
    public function it_changes_contact_details_and_choices_in_one_request(): void
    {
        $client = self::createClient();
        $member = self::actingAs($client);

        $client->jsonRequest('PATCH', '/api/v1/me', ['phone' => '020 123 4567', 'consentContactShare' => true, 'notifyOpenRounds' => true, 'language' => 'en']);

        self::assertResponseStatusCodeSame(204);
        $this->assertSame(['020 123 4567', 'Dorpsstraat 1', true, true, Language::English], [
            $member->phone()?->value,
            $member->address(),
            $member->consentsToContactShare(),
            $member->wantsOpenRoundNotifications(),
            $member->language(),
        ]);
    }

    #[Test]
    public function it_keeps_the_fields_left_out(): void
    {
        $client = self::createClient();
        $member = self::actingAs($client);

        $client->jsonRequest('PATCH', '/api/v1/me', ['notifyOpenRounds' => true]);

        self::assertResponseStatusCodeSame(204);
        $this->assertSame(['06 1234 5678', 'Dorpsstraat 1', false, true], [
            $member->phone()?->value,
            $member->address(),
            $member->consentsToContactShare(),
            $member->wantsOpenRoundNotifications(),
        ]);
    }

    #[Test]
    public function it_clears_the_phone_number_and_address_set_to_null(): void
    {
        $client = self::createClient();
        $member = self::actingAs($client);

        $client->jsonRequest('PATCH', '/api/v1/me', ['phone' => null, 'address' => null]);

        self::assertResponseStatusCodeSame(204);
        $this->assertSame([null, null], [$member->phone(), $member->address()]);
    }

    #[Test]
    public function it_refuses_empty_text_for_the_phone_number_and_address(): void
    {
        $client = self::createClient();
        $member = self::actingAs($client);

        $client->jsonRequest('PATCH', '/api/v1/me', ['phone' => '', 'address' => '']);

        self::assertResponseStatusCodeSame(422);
        /** @var array{violations: list<array{field: string}>} $problem */
        $problem = self::json($client);
        $this->assertSame(['phone', 'address'], \array_column($problem['violations'], 'field'));
        $this->assertSame(['06 1234 5678', 'Dorpsstraat 1'], [$member->phone()?->value, $member->address()]);
    }

    #[Test]
    public function it_refuses_null_for_a_choice(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->jsonRequest('PATCH', '/api/v1/me', ['consentContactShare' => null]);

        self::assertResponseStatusCodeSame(422);
    }

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function languagesTheAppDoesNotSpeak(): iterable
    {
        yield 'another language' => ['de'];
        yield 'capitals' => ['NL'];
        yield 'a region with it' => ['nl-NL'];
        yield 'empty text' => [''];
        yield 'none, as a choice cannot be undone' => [null];
    }

    #[DataProvider('languagesTheAppDoesNotSpeak')]
    #[Test]
    public function it_refuses_a_language_the_app_does_not_speak(?string $language): void
    {
        $client = self::createClient();
        $member = self::actingAs($client);
        $member->changeLanguage(Language::Dutch);

        $client->jsonRequest('PATCH', '/api/v1/me', ['language' => $language]);

        self::assertResponseStatusCodeSame(422);
        /** @var array{violations: list<array{field: string}>} $problem */
        $problem = self::json($client);
        $this->assertSame([['language'], Language::Dutch], [\array_column($problem['violations'], 'field'), $member->language()]);
    }

    /**
     * A hijacked session could otherwise move the address a login code goes to.
     */
    #[Test]
    public function it_refuses_a_new_name_or_email_address(): void
    {
        $client = self::createClient();
        $member = self::actingAs($client);

        $client->jsonRequest('PATCH', '/api/v1/me', ['email' => 'kaper@example.org', 'name' => 'Iemand Anders']);

        self::assertResponseStatusCodeSame(422);
        $this->assertSame(['ingelogd@example.org', 'Ingelogd Lid', []], [
            $member->email()?->value,
            $member->name(),
            self::service(RecordingAuditTrail::class)->recorded,
        ]);
    }

    #[Test]
    public function it_refuses_an_invalid_phone_number(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->jsonRequest('PATCH', '/api/v1/me', ['phone' => 'bel me maar']);

        self::assertResponseStatusCodeSame(422);
        $this->assertSame('urn:buurtpreventie:problem:invalid_phone_number', self::json($client)['type'] ?? null);
    }
}
