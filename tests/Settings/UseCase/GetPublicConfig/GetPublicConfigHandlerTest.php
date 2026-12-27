<?php

declare(strict_types=1);

namespace App\Tests\Settings\UseCase\GetPublicConfig;

use App\Settings\Domain\Setting;
use App\Settings\UseCase\GetPublicConfig\GetPublicConfig;
use App\Settings\UseCase\GetPublicConfig\GetPublicConfigHandler;
use App\Shared\Domain\Actor;
use App\Shared\Domain\AppUrl;
use App\Shared\Domain\Channel;
use App\Shared\Domain\Role;
use App\Tests\Settings\Fake\FixedAppVersion;
use App\Tests\Settings\Fake\FixedStandardTexts;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Shared\Fake\FixedExecutionContext;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class GetPublicConfigHandlerTest extends TestCase
{
    private InMemorySettingRepository $settings;
    private Setting $contactLinks;

    #[Override]
    protected function setUp(): void
    {
        $this->settings = new InMemorySettingRepository();
        $this->settings->add(Setting::of('association.name', 'Eastside Watch'));
        $this->settings->add(Setting::of('brand.primary', '#0b4f6c'));
        $this->settings->add(Setting::of('contact.name', 'Anna Hughes'));
        $this->settings->add(Setting::of('contact.phone', '06 1234 5678'));
        $this->contactLinks = Setting::of(
            'community.contact_links',
            '[{"name":"Group","link":"https://example.org/group","explanation":"Share what you see."}]',
        );
        $this->settings->add($this->contactLinks);
        $this->settings->add(Setting::of('text.privacy_url', 'https://example.org/privacy'));
        $this->settings->add(Setting::of('patrol.minimum_walkers', '3'));
    }

    #[Test]
    public function it_gives_name_colours_texts_and_staffing(): void
    {
        $this->settings->add(Setting::of('app.language', 'en'));
        $this->settings->add(Setting::of('text.welcome', 'Welcome, walkers.'));

        $config = $this->handler()(new GetPublicConfig());

        $this->assertSame(
            [
                'Eastside Watch',
                'Buurtpreventie',
                ['#0b4f6c', '#1e3a8a', '#93b4fc', '#dbe5ff'],
                'en',
                [['language' => 'en', 'text' => 'Welcome, walkers.']],
                [['language' => 'en', 'text' => 'Standard text.emergency in en']],
                'https://example.org/privacy',
                null,
                3,
                7,
            ],
            [
                $config->associationName,
                $config->associationShortName,
                [$config->primaryColor, $config->accentColor, $config->primaryDarkColor, $config->accentDarkColor],
                $config->language,
                $config->welcomeText,
                $config->emergencyText,
                $config->privacyUrl,
                $config->accessibilityUrl,
                $config->minimumWalkers,
                $config->maximumWalkers,
            ],
        );
    }

    /**
     * @return iterable<string, array{string, ?string, string}>
     */
    public static function languages(): iterable
    {
        yield 'none asked for, English association' => ['en', null, 'en'];
        yield 'English asked for, Dutch association' => ['nl', 'en', 'en'];
        yield 'Dutch asked for, English association' => ['en', 'nl', 'nl'];
    }

    #[Test]
    #[DataProvider('languages')]
    public function it_gives_the_standard_texts_in_the_language_asked_for_or_that_of_the_association(
        string $ofAssociation,
        ?string $askedFor,
        string $expected,
    ): void {
        $this->settings->add(Setting::of('app.language', $ofAssociation));

        $config = $this->handler()(new GetPublicConfig($askedFor));

        $this->assertSame(
            [
                $ofAssociation,
                [['language' => $expected, 'text' => 'Standard text.welcome in ' . $expected]],
                [['language' => $expected, 'text' => 'Standard text.emergency in ' . $expected]],
            ],
            [$config->language, $config->welcomeText, $config->emergencyText],
        );
    }

    #[Test]
    public function it_gives_a_text_of_the_association_as_written_whatever_language_is_asked_for(): void
    {
        $this->settings->add(Setting::of('text.welcome', 'Welkom.'));
        $this->settings->add(Setting::of('text.emergency', "Bel 112.\n\n[en]\nCall 112."));

        $config = $this->handler()(new GetPublicConfig('en'));

        $this->assertSame(
            [
                [['language' => 'nl', 'text' => 'Welkom.']],
                [['language' => 'nl', 'text' => 'Bel 112.'], ['language' => 'en', 'text' => 'Call 112.']],
            ],
            [$config->welcomeText, $config->emergencyText],
        );
    }

    /**
     * Without the standard text, whoever needs help would find an empty screen.
     */
    #[Test]
    public function it_gives_the_standard_text_for_one_that_holds_only_language_codes(): void
    {
        $this->settings->add(Setting::of('text.emergency', "[nl]\n[en]"));

        $config = $this->handler()(new GetPublicConfig());

        $this->assertSame([['language' => 'nl', 'text' => 'Standard text.emergency in nl']], $config->emergencyText);
    }

    /**
     * The app asks GET /me only when a member is logged in: its 401 would be an error in the console of the browser.
     */
    #[Test]
    public function it_tells_a_visitor_that_nobody_is_logged_in(): void
    {
        $config = $this->handler()(new GetPublicConfig());

        $this->assertFalse($config->loggedIn);
    }

    #[Test]
    public function it_tells_a_member_that_somebody_is_logged_in(): void
    {
        $config = $this->handler(new Actor(Uuid::v7(), [Role::Walker]))(new GetPublicConfig());

        $this->assertTrue($config->loggedIn);
    }

    /**
     * A public version number tells an attacker which known weakness an installation that lags behind has.
     */
    #[Test]
    public function it_keeps_the_version_from_a_visitor(): void
    {
        $config = $this->handler()(new GetPublicConfig());

        $this->assertNull($config->version);
    }

    #[Test]
    public function it_gives_a_member_the_version(): void
    {
        $config = $this->handler(new Actor(Uuid::v7(), [Role::Walker]))(new GetPublicConfig());

        $this->assertSame('v4.0.0+74466b0', $config->version);
    }

    /**
     * The configuration is public, also to search engines: the contact of the coordinator stays with members.
     */
    #[Test]
    public function it_keeps_the_contact_from_a_visitor_with_the_same_keys(): void
    {
        $config = $this->handler()(new GetPublicConfig());

        $this->assertSame(['name' => null, 'email' => null, 'phone' => null], $config->contact);
    }

    /**
     * A contact link can be an invitation: whoever holds it can join the group and see the phone number of every member.
     */
    #[Test]
    public function it_keeps_the_contact_links_from_a_visitor(): void
    {
        $config = $this->handler()(new GetPublicConfig());

        $this->assertNull($config->contactLinks);
    }

    #[Test]
    public function it_gives_a_member_the_contact_links(): void
    {
        $config = $this->handler(new Actor(Uuid::v7(), [Role::Walker]))(new GetPublicConfig());

        $this->assertSame([['name' => 'Group', 'link' => 'https://example.org/group', 'explanation' => 'Share what you see.']], $config->contactLinks);
    }

    #[Test]
    public function it_gives_a_member_an_empty_list_when_the_association_has_no_contact_links(): void
    {
        $this->settings->remove($this->contactLinks);

        $config = $this->handler(new Actor(Uuid::v7(), [Role::Walker]))(new GetPublicConfig());

        $this->assertSame([], $config->contactLinks);
    }

    #[Test]
    public function it_gives_a_member_the_contact(): void
    {
        $config = $this->handler(new Actor(Uuid::v7(), [Role::Walker]))(new GetPublicConfig());

        $this->assertSame(['name' => 'Anna Hughes', 'email' => null, 'phone' => '06 1234 5678'], $config->contact);
    }

    #[Test]
    public function it_gives_the_default_icon_and_no_logo_under_the_path_of_the_base_url_until_they_are_uploaded(): void
    {
        $config = $this->handler()(new GetPublicConfig());

        $this->assertSame(
            [
                null,
                [
                    ['size' => 512, 'url' => '/buurtpreventie/api/v1/media/brand/icon-512-defa0170030b4f6c.png'],
                    ['size' => 192, 'url' => '/buurtpreventie/api/v1/media/brand/icon-192-defa0170030b4f6c.png'],
                    ['size' => 180, 'url' => '/buurtpreventie/api/v1/media/brand/icon-180-defa0170030b4f6c.png'],
                    ['size' => 32, 'url' => '/buurtpreventie/api/v1/media/brand/icon-32-defa0170030b4f6c.png'],
                ],
            ],
            [$config->logoUrl, $config->icons],
        );
    }

    #[Test]
    public function it_gives_the_uploaded_logo_and_icon(): void
    {
        $this->settings->add(Setting::of('brand.logo', '0123456789abcdef'));
        $this->settings->add(Setting::of('brand.icon', 'fedcba9876543210'));

        $config = $this->handler()(new GetPublicConfig());

        $this->assertSame(
            ['/buurtpreventie/api/v1/media/brand/logo-512-0123456789abcdef.png', '/buurtpreventie/api/v1/media/brand/icon-192-fedcba9876543210.png'],
            [$config->logoUrl, $config->icons[1]['url']],
        );
    }

    private function handler(?Actor $actor = null): GetPublicConfigHandler
    {
        return new GetPublicConfigHandler(
            $this->settings,
            new FixedStandardTexts(),
            new FixedExecutionContext($actor, Channel::Web),
            AppUrl::fromString('https://example.org/buurtpreventie/'),
            new FixedAppVersion(),
        );
    }
}
