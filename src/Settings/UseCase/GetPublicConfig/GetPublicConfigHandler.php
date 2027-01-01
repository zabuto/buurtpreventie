<?php

declare(strict_types=1);

namespace App\Settings\UseCase\GetPublicConfig;

use App\Settings\Domain\AppVersion;
use App\Settings\Domain\BrandImageFile;
use App\Settings\Domain\BrandImageKind;
use App\Settings\Domain\ContactLinks;
use App\Settings\Domain\Rendition;
use App\Settings\Domain\SettingName;
use App\Settings\Domain\SettingRepository;
use App\Settings\Domain\Settings;
use App\Settings\Domain\StandardTexts;
use App\Settings\Domain\TextInLanguages;
use App\Shared\Domain\AppUrl;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\ReadAction;

/**
 * What the frontend needs to look and speak like the association, for anyone, logged in or not. The contact of the
 * coordinator is personal data, and a contact link can be an invitation that lets anyone into a group with the phone
 * numbers of its members. The version tells which known weakness an installation that lags behind has. A visitor gets
 * the same keys with null.
 */
#[ReadAction]
final readonly class GetPublicConfigHandler
{
    public function __construct(
        private SettingRepository $settings,
        private StandardTexts $standardTexts,
        private ExecutionContext $context,
        private AppUrl $appUrl,
        private AppVersion $version,
    ) {
    }

    public function __invoke(GetPublicConfig $input): GetPublicConfigOutput
    {
        $settings = Settings::of($this->settings->all());
        $language = (string) $settings->value(SettingName::Language);
        $loggedIn = null !== $this->context->actor();

        return new GetPublicConfigOutput(
            associationName: (string) $settings->value(SettingName::AssociationName),
            associationShortName: (string) $settings->value(SettingName::AssociationShortName),
            primaryColor: (string) $settings->value(SettingName::PrimaryColor),
            accentColor: (string) $settings->value(SettingName::AccentColor),
            primaryDarkColor: (string) $settings->value(SettingName::PrimaryDarkColor),
            accentDarkColor: (string) $settings->value(SettingName::AccentDarkColor),
            logoUrl: $this->logoUrl($settings),
            icons: $this->icons($settings),
            language: $language,
            welcomeText: $this->text($settings, SettingName::WelcomeText, $input->language ?? $language),
            emergencyText: $this->text($settings, SettingName::EmergencyText, $input->language ?? $language),
            privacyUrl: $settings->value(SettingName::PrivacyUrl),
            accessibilityUrl: $settings->value(SettingName::AccessibilityUrl),
            minimumWalkers: $settings->number(SettingName::MinimumWalkers),
            maximumWalkers: $settings->number(SettingName::MaximumWalkers),
            contact: [
                'name' => $loggedIn ? $settings->value(SettingName::ContactName) : null,
                'email' => $loggedIn ? $settings->value(SettingName::ContactEmail) : null,
                'phone' => $loggedIn ? $settings->value(SettingName::ContactPhone) : null,
            ],
            contactLinks: $loggedIn ? ContactLinks::rowsIn((string) $settings->value(SettingName::ContactLinks)) : null,
            version: $loggedIn ? $this->version->current() : null,
            loggedIn: $loggedIn,
        );
    }

    /**
     * The text of the association as it is written, or else the standard text: also for a text with nothing but language
     * codes, which would leave whoever needs help an empty screen.
     *
     * @return non-empty-list<array{language: string, text: string}>
     */
    private function text(Settings $settings, SettingName $name, string $languageOfStandardText): array
    {
        $written = TextInLanguages::partsOf((string) $settings->value($name), (string) $settings->value(SettingName::Language));
        if ([] !== $written) {
            return $written;
        }

        return [['language' => $languageOfStandardText, 'text' => $this->standardTexts->of($name, $languageOfStandardText)]];
    }

    private function logoUrl(Settings $settings): ?string
    {
        $version = $settings->value(SettingName::Logo);

        return null === $version ? null : $this->url(BrandImageFile::of(BrandImageKind::Logo, 512, $version));
    }

    /**
     * @return list<array{size: int, url: string}>
     */
    private function icons(Settings $settings): array
    {
        $version = $settings->iconVersion();

        return \array_map(
            fn(Rendition $rendition): array => [
                'size' => $rendition->size,
                'url' => $this->url(BrandImageFile::of(BrandImageKind::Icon, $rendition->size, $version)),
            ],
            BrandImageKind::Icon->renditions(),
        );
    }

    private function url(BrandImageFile $file): string
    {
        return $this->appUrl->pathTo($file->path());
    }
}
