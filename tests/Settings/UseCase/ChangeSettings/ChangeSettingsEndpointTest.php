<?php

declare(strict_types=1);

namespace App\Tests\Settings\UseCase\ChangeSettings;

use App\Settings\Domain\Setting;
use App\Shared\Domain\Role;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * PATCH and GET /admin/settings: a JSON Merge Patch over every setting, and what the admin reads back.
 */
#[Group('functional')]
final class ChangeSettingsEndpointTest extends ApiTestCase
{
    private const array CONTACT_LINK = ['name' => 'Report', 'link' => 'https://example.org/report'];

    #[Test]
    public function it_changes_what_the_patch_holds_and_shows_it_back(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        self::actingAs($client, Role::Admin);
        self::stored('contact.name', 'Anna de Vries');

        $client->jsonRequest('PATCH', '/api/v1/admin/settings', [
            'associationName' => 'Buurtpreventie Oost',
            'primaryColor' => '#0B4F6C',
            'contactName' => null,
            'contactLinks' => [
                ['name' => 'Neighbourhood group', 'link' => 'https://example.org/group', 'explanation' => 'Share what you see.'],
                ['name' => 'Call the council', 'link' => '14 0123'],
            ],
            'reminderDaysAhead' => 2,
            'openRoundsMailHour' => 18,
            'apiAccess' => false,
            'mcpAccess' => true,
            'mcpRoles' => ['walker', 'analyst', 'walker'],
            'welcomeText' => "Welkom.\n\n[en]\nWelcome.",
        ]);
        self::assertResponseStatusCodeSame(204);
        $client->jsonRequest('GET', '/api/v1/admin/settings');

        self::assertResponseIsSuccessful();
        /** @var array<string, mixed> $settings */
        $settings = self::json($client);
        $this->assertSame(
            ['Buurtpreventie Oost', '#0b4f6c', null, 2, 18, false, true, ['analyst', 'walker'], 'Buurtpreventie'],
            [
                $settings['associationName'],
                $settings['primaryColor'],
                $settings['contactName'],
                $settings['reminderDaysAhead'],
                $settings['openRoundsMailHour'],
                $settings['apiAccess'],
                $settings['mcpAccess'],
                $settings['mcpRoles'],
                $settings['associationShortName'],
            ],
        );
        $this->assertSame(
            [
                ['name' => 'Neighbourhood group', 'link' => 'https://example.org/group', 'explanation' => 'Share what you see.'],
                ['name' => 'Call the council', 'link' => '14 0123', 'explanation' => null],
            ],
            $settings['contactLinks'] ?? null,
        );
        $this->assertSame("Welkom.\n\n[en]\nWelcome.", $settings['welcomeText'] ?? null);
        $this->assertIsString($settings['emergencyText'] ?? null);
        $this->assertStringStartsWith('Is er gevaar,', $settings['emergencyText']);
    }

    #[Test]
    public function it_takes_a_welcome_and_an_emergency_text_of_2000_characters(): void
    {
        $client = self::createClient();
        self::actingAs($client, Role::Admin);

        $client->jsonRequest('PATCH', '/api/v1/admin/settings', ['welcomeText' => \str_repeat('é', 2000), 'emergencyText' => \str_repeat('é', 2000)]);

        self::assertResponseStatusCodeSame(204);
    }

    #[Test]
    public function it_gives_the_app_the_colours_of_the_chosen_theme(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        self::actingAs($client, Role::Admin);

        $client->jsonRequest('PATCH', '/api/v1/admin/settings', ['colorTheme' => 'purple']);
        self::assertResponseStatusCodeSame(204);
        $client->jsonRequest('GET', '/api/v1/admin/settings');
        $settings = self::json($client);
        $client->jsonRequest('GET', '/api/v1/config');
        $config = self::json($client);

        $this->assertSame(['purple', '#6e2c82', '#cfa6dc'], [$settings['colorTheme'] ?? null, $config['primaryColor'], $config['primaryDarkColor']]);
    }

    #[Test]
    public function it_names_the_colour_that_does_not_go_with_a_theme(): void
    {
        $client = self::createClient();
        self::actingAs($client, Role::Admin);

        $client->jsonRequest('PATCH', '/api/v1/admin/settings', ['colorTheme' => 'purple', 'accentColor' => '#1e3a8a']);

        self::assertResponseStatusCodeSame(422);
        $problem = self::json($client);
        $this->assertSame(['urn:buurtpreventie:problem:invalid_setting', 'brand.accent'], [$problem['type'], $problem['setting'] ?? null]);
        $this->assertSame([], self::service(InMemorySettingRepository::class)->all());
    }

    /**
     * No role at all leaves MCP to the members the admin picks one by one.
     */
    #[Test]
    public function it_takes_an_empty_list_of_roles_for_mcp(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        self::actingAs($client, Role::Admin);

        $client->jsonRequest('PATCH', '/api/v1/admin/settings', ['mcpRoles' => []]);
        self::assertResponseStatusCodeSame(204);
        $client->jsonRequest('GET', '/api/v1/admin/settings');

        $this->assertSame([], self::json($client)['mcpRoles'] ?? null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function malformed(): iterable
    {
        yield 'empty name' => [['associationName' => ''], 'associationName'];
        yield 'short name too long' => [['associationShortName' => \str_repeat('a', 31)], 'associationShortName'];
        yield 'theme that does not exist' => [['colorTheme' => 'pink'], 'colorTheme'];
        yield 'colour by name' => [['accentColor' => 'orange'], 'accentColor'];
        yield 'email address without domain' => [['contactEmail' => 'anna'], 'contactEmail'];
        yield 'six contact links' => [['contactLinks' => \array_fill(0, 6, self::CONTACT_LINK)], 'contactLinks'];
        yield 'text for the contact links' => [['contactLinks' => '14 0123'], 'contactLinks'];
        yield 'text for a contact link' => [['contactLinks' => [self::CONTACT_LINK, '14 0123']], 'contactLinks[1]'];
        yield 'null for a contact link' => [['contactLinks' => [null]], 'contactLinks[0]'];
        yield 'welcome text too long' => [['welcomeText' => \str_repeat('a', 2001)], 'welcomeText'];
        yield 'empty emergency text' => [['emergencyText' => ''], 'emergencyText'];
        yield 'emergency text too long' => [['emergencyText' => \str_repeat('a', 2001)], 'emergencyText'];
        yield 'privacy page over http' => [['privacyUrl' => 'http://example.org/privacy'], 'privacyUrl'];
        yield 'one walker as the minimum' => [['minimumWalkers' => 1], 'minimumWalkers'];
        yield 'one walker as the maximum' => [['maximumWalkers' => 1], 'maximumWalkers'];
        yield 'reminder too far ahead' => [['reminderDaysAhead' => 8], 'reminderDaysAhead'];
        yield 'mail on open rounds at night' => [['openRoundsMailHour' => 21], 'openRoundsMailHour'];
        yield 'language without texts' => [['language' => 'de'], 'language'];
        yield 'text for a switch' => [['apiAccess' => 'off'], 'apiAccess'];
        yield 'role for MCP that does not exist' => [['mcpRoles' => ['walker', 'member']], 'mcpRoles[1]'];
        yield 'text for the roles for MCP' => [['mcpRoles' => 'walker'], 'mcpRoles'];
    }

    /**
     * @param array<string, mixed> $patch
     */
    #[Test]
    #[DataProvider('malformed')]
    public function it_refuses_a_malformed_field_by_name(array $patch, string $field): void
    {
        $client = self::createClient();
        self::actingAs($client, Role::Admin);

        $client->jsonRequest('PATCH', '/api/v1/admin/settings', $patch);

        self::assertResponseStatusCodeSame(422);
        /** @var array{violations: list<array{field: string}>} $problem */
        $problem = self::json($client);
        $this->assertSame([$field], \array_column($problem['violations'], 'field'));
        $this->assertSame([], self::service(InMemorySettingRepository::class)->all());
    }

    #[Test]
    public function it_explains_a_malformed_colour_in_dutch(): void
    {
        $client = self::createClient();
        self::actingAs($client, Role::Admin);

        $client->jsonRequest('PATCH', '/api/v1/admin/settings', ['primaryColor' => 'red'], ['HTTP_ACCEPT_LANGUAGE' => 'nl']);

        self::assertResponseStatusCodeSame(422);
        $this->assertSame(
            [['field' => 'primaryColor', 'message' => 'Deze waarde moet een kleurcode zijn, zoals #1f5f8b.']],
            self::json($client)['violations'] ?? null,
        );
    }

    #[Test]
    public function it_explains_a_colour_without_enough_contrast(): void
    {
        $client = self::createClient();
        self::actingAs($client, Role::Admin);

        $client->jsonRequest('PATCH', '/api/v1/admin/settings', ['associationName' => 'Buurtpreventie Oost', 'primaryDarkColor' => '#868686']);

        self::assertResponseStatusCodeSame(422);
        /** @var array<string, mixed> $problem */
        $problem = self::json($client);
        $this->assertSame(
            ['urn:buurtpreventie:problem:insufficient_contrast', 'brand.primary_dark', 4.49, 4.5],
            [$problem['type'], $problem['setting'], $problem['ratio'], $problem['required']],
        );
        $this->assertSame([], self::service(InMemorySettingRepository::class)->all());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function contactLinksOutsideTheRule(): iterable
    {
        yield 'no name' => [['name' => null], 'invalid_contact_link', 'contactLinks[1][name]'];
        yield 'list as link' => [['link' => ['https://example.org/report']], 'invalid_contact_link', 'contactLinks[1][link]'];
        yield 'empty name' => [['name' => ''], 'invalid_contact_link', 'contactLinks[1][name]'];
        yield 'explanation too long' => [['explanation' => \str_repeat('a', 101)], 'invalid_contact_link', 'contactLinks[1][explanation]'];
        yield 'web address over http' => [['link' => 'http://example.org/report'], 'invalid_contact_link', 'contactLinks[1][link]'];
        yield '112' => [['link' => '112'], 'emergency_number_as_contact_link', 'contactLinks[1][link]'];
    }

    /**
     * @param array<string, mixed> $change
     */
    #[Test]
    #[DataProvider('contactLinksOutsideTheRule')]
    public function it_names_the_row_and_field_of_a_contact_link_that_breaks_the_rule(array $change, string $code, string $field): void
    {
        $client = self::createClient();
        self::actingAs($client, Role::Admin);

        $client->jsonRequest('PATCH', '/api/v1/admin/settings', ['contactLinks' => [self::CONTACT_LINK, [...self::CONTACT_LINK, ...$change]]]);

        self::assertResponseStatusCodeSame(422);
        $problem = self::json($client);
        $this->assertSame(['urn:buurtpreventie:problem:' . $code, $field], [$problem['type'], $problem['field'] ?? null]);
        $this->assertSame([], self::service(InMemorySettingRepository::class)->all());
    }

    private static function stored(string $name, string $value): void
    {
        self::service(InMemorySettingRepository::class)->add(Setting::of($name, $value));
    }
}
