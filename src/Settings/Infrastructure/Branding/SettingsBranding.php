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
use App\Shared\Domain\BrandingSource;
use App\Shared\Domain\Language;
use App\Shared\Infrastructure\Log\Cause;
use Override;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Exception\IOException;

/**
 * Reads the settings afresh on every call, so a mail always carries the branding of the moment it leaves.
 */
final readonly class SettingsBranding implements BrandingSource
{
    private const int MAIL_LOGO_SIZE = 128;

    public function __construct(
        private SettingRepository $settings,
        private BrandImages $images,
        private LoggerInterface $logger,
    ) {
    }

    #[Override]
    public function now(?Language $language = null): Branding
    {
        $settings = Settings::of($this->settings->all());
        $associationName = (string) $settings->value(SettingName::AssociationName);

        return new BrandingSnapshot(
            associationName: $associationName,
            senderName: $settings->value(SettingName::MailSenderName) ?? $associationName,
            primaryColor: (string) $settings->value(SettingName::PrimaryColor),
            primaryDarkColor: (string) $settings->value(SettingName::PrimaryDarkColor),
            language: $language->value ?? (string) $settings->value(SettingName::Language),
            mailLogo: $this->logo($settings),
            contactEmail: $settings->value(SettingName::ContactEmail),
        );
    }

    /**
     * A logo the app may not read, such as one with another owner after a restore, stays out of the mail: a login code has
     * to arrive all the same.
     */
    private function logo(Settings $settings): ?string
    {
        $version = $settings->value(SettingName::Logo);
        if (null === $version) {
            return null;
        }

        try {
            return $this->images->content(BrandImageFile::of(BrandImageKind::Logo, self::MAIL_LOGO_SIZE, $version));
        } catch (IOException $exception) {
            $this->logger->error('Mail logo not read, the mail goes without it: {cause}', [
                'cause' => Cause::of($exception),
                'exception' => $exception,
            ]);

            return null;
        }
    }
}
