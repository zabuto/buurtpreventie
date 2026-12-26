<?php

declare(strict_types=1);

namespace App\Tests\Settings\UseCase\GetSettings;

use App\Settings\Domain\Setting;
use App\Settings\UseCase\GetSettings\GetSettings;
use App\Settings\UseCase\GetSettings\GetSettingsHandler;
use App\Settings\UseCase\GetSettings\GetSettingsOutput;
use App\Shared\Domain\AccessDenied;
use App\Tests\Settings\Fake\FixedStandardTexts;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Shared\Fake\FakeAuthorization;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class GetSettingsHandlerTest extends TestCase
{
    #[Test]
    public function it_gives_every_setting_with_its_stored_value_or_default_and_names_the_defaults(): void
    {
        $settings = new InMemorySettingRepository();
        $settings->add(Setting::of('association.name', 'Buurtpreventie Oost'));
        $settings->add(Setting::of('contact.phone', '06 1234 5678'));
        $settings->add(Setting::of('text.welcome.en', 'Welcome, walkers.'));
        $settings->add(Setting::of('patrol.reminder_days_ahead', '2'));
        $settings->add(Setting::of('integrations.api_access', '0'));
        $settings->add(Setting::of('community.public_space_report_url', 'https://example.org/report'));

        $output = new GetSettingsHandler($settings, new FixedStandardTexts(), FakeAuthorization::granting())(new GetSettings());

        $this->assertEquals(
            new GetSettingsOutput(
                associationName: 'Buurtpreventie Oost',
                associationShortName: 'Buurtpreventie',
                colorTheme: 'blue',
                primaryColor: '#1d4ed8',
                accentColor: '#1e3a8a',
                primaryDarkColor: '#93b4fc',
                accentDarkColor: '#dbe5ff',
                contactName: null,
                contactEmail: null,
                contactPhone: '06 1234 5678',
                groupUrl: null,
                publicSpaceReportUrl: 'https://example.org/report',
                mailSenderName: null,
                welcomeTextNl: 'Standard text.welcome.nl',
                welcomeTextEn: 'Welcome, walkers.',
                emergencyTextNl: 'Standard text.emergency.nl',
                emergencyTextEn: 'Standard text.emergency.en',
                privacyUrl: null,
                accessibilityUrl: null,
                minimumWalkers: 2,
                maximumWalkers: 7,
                reminderDaysAhead: 2,
                openRoundsMailHour: 9,
                language: 'nl',
                apiAccess: false,
                mcpAccess: false,
                mcpRoles: ['admin', 'analyst', 'coordinator', 'walker'],
                defaults: [
                    'associationShortName',
                    'colorTheme',
                    'primaryColor',
                    'accentColor',
                    'primaryDarkColor',
                    'accentDarkColor',
                    'contactName',
                    'contactEmail',
                    'groupUrl',
                    'mailSenderName',
                    'welcomeTextNl',
                    'emergencyTextNl',
                    'emergencyTextEn',
                    'privacyUrl',
                    'accessibilityUrl',
                    'minimumWalkers',
                    'maximumWalkers',
                    'openRoundsMailHour',
                    'language',
                    'mcpAccess',
                    'mcpRoles',
                ],
            ),
            $output,
        );
    }

    #[Test]
    public function it_gives_an_empty_list_when_no_role_may_use_mcp(): void
    {
        $settings = new InMemorySettingRepository();
        $settings->add(Setting::of('integrations.mcp_roles', ''));

        $output = new GetSettingsHandler($settings, new FixedStandardTexts(), FakeAuthorization::granting())(new GetSettings());

        $this->assertSame([], $output->mcpRoles);
    }

    #[Test]
    public function it_shows_nothing_when_access_is_denied(): void
    {
        $authorization = FakeAuthorization::refusing();

        $this->expectException(AccessDenied::class);

        new GetSettingsHandler(new InMemorySettingRepository(), new FixedStandardTexts(), $authorization)(new GetSettings());
    }
}
