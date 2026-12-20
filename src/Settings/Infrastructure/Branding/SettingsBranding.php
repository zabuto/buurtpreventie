<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Branding;

use App\Settings\Domain\BrandImageFile;
use App\Settings\Domain\BrandImageKind;
use App\Settings\Domain\BrandImages;
use App\Settings\Domain\SettingName;
use App\Settings\Domain\SettingRepository;
use App\Settings\Domain\Settings;
use App\Shared\Domain\Branding;
use Override;

/**
 * Reads the settings afresh on every call, so a mail always carries the branding of the moment it leaves; a mail takes
 * one snapshot through now().
 */
final readonly class SettingsBranding implements Branding
{
    private const int MAIL_LOGO_SIZE = 128;

    public function __construct(
        private SettingRepository $settings,
        private BrandImages $images,
    ) {
    }

    #[Override]
    public function now(): Branding
    {
        $settings = $this->settings();
        $associationName = (string) $settings->value(SettingName::AssociationName);

        return new BrandingSnapshot(
            associationName: $associationName,
            senderName: $settings->value(SettingName::MailSenderName) ?? $associationName,
            primaryColor: (string) $settings->value(SettingName::PrimaryColor),
            primaryDarkColor: (string) $settings->value(SettingName::PrimaryDarkColor),
            language: (string) $settings->value(SettingName::Language),
            mailLogo: $this->logo($settings),
            contactEmail: $settings->value(SettingName::ContactEmail),
        );
    }

    #[Override]
    public function associationName(): string
    {
        return (string) $this->settings()->value(SettingName::AssociationName);
    }

    #[Override]
    public function senderName(): string
    {
        return $this->settings()->value(SettingName::MailSenderName) ?? $this->associationName();
    }

    #[Override]
    public function primaryColor(): string
    {
        return (string) $this->settings()->value(SettingName::PrimaryColor);
    }

    #[Override]
    public function primaryDarkColor(): string
    {
        return (string) $this->settings()->value(SettingName::PrimaryDarkColor);
    }

    #[Override]
    public function language(): string
    {
        return (string) $this->settings()->value(SettingName::Language);
    }

    #[Override]
    public function mailLogo(): ?string
    {
        return $this->logo($this->settings());
    }

    #[Override]
    public function contactEmail(): ?string
    {
        return $this->settings()->value(SettingName::ContactEmail);
    }

    private function settings(): Settings
    {
        return Settings::of($this->settings->all());
    }

    private function logo(Settings $settings): ?string
    {
        $version = $settings->value(SettingName::Logo);

        return null === $version ? null : $this->images->content(BrandImageFile::of(BrandImageKind::Logo, self::MAIL_LOGO_SIZE, $version));
    }
}
