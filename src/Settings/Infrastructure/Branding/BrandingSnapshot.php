<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Branding;

use App\Shared\Domain\Branding;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The branding of one moment, read once, so a mail that asks for each value in turn costs one read. A value, not a
 * service: SettingsBranding makes it.
 */
#[Exclude]
final readonly class BrandingSnapshot implements Branding
{
    public function __construct(
        private string $associationName,
        private string $senderName,
        private string $primaryColor,
        private string $primaryDarkColor,
        private string $language,
        private ?string $mailLogo,
        private ?string $contactEmail,
    ) {
    }

    #[Override]
    public function now(): Branding
    {
        return $this;
    }

    #[Override]
    public function associationName(): string
    {
        return $this->associationName;
    }

    #[Override]
    public function senderName(): string
    {
        return $this->senderName;
    }

    #[Override]
    public function primaryColor(): string
    {
        return $this->primaryColor;
    }

    #[Override]
    public function primaryDarkColor(): string
    {
        return $this->primaryDarkColor;
    }

    #[Override]
    public function language(): string
    {
        return $this->language;
    }

    #[Override]
    public function mailLogo(): ?string
    {
        return $this->mailLogo;
    }

    #[Override]
    public function contactEmail(): ?string
    {
        return $this->contactEmail;
    }
}
