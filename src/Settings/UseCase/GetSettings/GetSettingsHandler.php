<?php

declare(strict_types=1);

namespace App\Settings\UseCase\GetSettings;

use App\Settings\Domain\ContactLinks;
use App\Settings\Domain\RoleList;
use App\Settings\Domain\SettingName;
use App\Settings\Domain\SettingRepository;
use App\Settings\Domain\Settings;
use App\Settings\Domain\StandardTexts;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\ReadAction;

/**
 * Every setting with the value that counts, for the admin who changes them; a text the association has not written
 * shows the standard text in the language of the association, so the admin edits from what most members see.
 */
#[ReadAction]
final readonly class GetSettingsHandler
{
    public function __construct(
        private SettingRepository $settings,
        private StandardTexts $standardTexts,
        private Authorization $authorization,
    ) {
    }

    public function __invoke(GetSettings $input): GetSettingsOutput
    {
        $this->authorization->denyUnlessGranted('settings.view');

        $settings = Settings::of($this->settings->all());
        $language = (string) $settings->value(SettingName::Language);
        $value = $settings->value(...);
        $number = $settings->number(...);
        $isOn = $settings->isOn(...);

        return new GetSettingsOutput(
            associationName: (string) $value(SettingName::AssociationName),
            associationShortName: (string) $value(SettingName::AssociationShortName),
            colorTheme: (string) $value(SettingName::ColorTheme),
            primaryColor: (string) $value(SettingName::PrimaryColor),
            accentColor: (string) $value(SettingName::AccentColor),
            primaryDarkColor: (string) $value(SettingName::PrimaryDarkColor),
            accentDarkColor: (string) $value(SettingName::AccentDarkColor),
            contactName: $value(SettingName::ContactName),
            contactEmail: $value(SettingName::ContactEmail),
            contactPhone: $value(SettingName::ContactPhone),
            contactLinks: ContactLinks::rowsIn((string) $value(SettingName::ContactLinks)),
            mailSenderName: $value(SettingName::MailSenderName),
            welcomeText: $value(SettingName::WelcomeText) ?? $this->standardTexts->of(SettingName::WelcomeText, $language),
            emergencyText: $value(SettingName::EmergencyText) ?? $this->standardTexts->of(SettingName::EmergencyText, $language),
            privacyUrl: $value(SettingName::PrivacyUrl),
            accessibilityUrl: $value(SettingName::AccessibilityUrl),
            minimumWalkers: $number(SettingName::MinimumWalkers),
            maximumWalkers: $number(SettingName::MaximumWalkers),
            reminderDaysAhead: $number(SettingName::ReminderDaysAhead),
            openRoundsMailHour: $number(SettingName::OpenRoundsMailHour),
            language: $language,
            apiAccess: $isOn(SettingName::ApiAccess),
            mcpAccess: $isOn(SettingName::McpAccess),
            mcpRoles: RoleList::of((string) $value(SettingName::McpRoles)),
            defaults: self::defaults($settings),
        );
    }

    /**
     * @return list<string> the fields that hold their default; an uploaded image is set by its upload only
     */
    private static function defaults(Settings $settings): array
    {
        return \array_values(\array_map(
            static fn(SettingName $name): string => $name->field(),
            \array_filter(SettingName::cases(), static fn(SettingName $name): bool => !$name->isUploaded() && $settings->isDefault($name)),
        ));
    }
}
