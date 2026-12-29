<?php

declare(strict_types=1);

namespace App\Tests\Settings\Infrastructure\Branding;

use App\Settings\Domain\BrandImageKind;
use App\Settings\Domain\Setting;
use App\Settings\Infrastructure\Branding\SettingsBranding;
use App\Tests\Settings\Fake\InMemoryBrandImages;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Settings\Fake\TestImages;
use App\Tests\Support\RecordingLogger;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Filesystem\Exception\IOException;

final class SettingsBrandingTest extends TestCase
{
    /**
     * A mail asks the branding for each value in turn; reading the settings per value would cost a query each.
     */
    #[Test]
    public function it_reads_the_settings_and_the_logo_once_for_the_branding_of_a_mail(): void
    {
        $images = new InMemoryBrandImages();
        $settings = new InMemorySettingRepository();
        $settings->add(Setting::of('association.name', 'Northside Watch'));
        $settings->add(Setting::of('mail.sender_name', 'Northside'));
        $settings->add(Setting::of('brand.primary', '#1f5f8b'));
        $settings->add(Setting::of('brand.primary_dark', '#8fc1e3'));
        $settings->add(Setting::of('app.language', 'en'));
        $settings->add(Setting::of('contact.email', 'contact@example.org'));
        $version = $images->store(BrandImageKind::Logo, TestImages::png(600, 200));
        $settings->add(Setting::of('brand.logo', $version));
        $logo = $images->files['logo-128-' . $version . '.png'];

        $branding = new SettingsBranding($settings, $images, new NullLogger())->now();

        $this->assertSame(
            ['Northside Watch', 'Northside', '#1f5f8b', '#8fc1e3', 'en', 'contact@example.org', $logo, $logo, 1, 1],
            [
                $branding->associationName(),
                $branding->senderName(),
                $branding->primaryColor(),
                $branding->primaryDarkColor(),
                $branding->language(),
                $branding->contactEmail(),
                $branding->mailLogo(),
                $branding->mailLogo(),
                $settings->allReads,
                $images->contentReads,
            ],
        );
    }

    /**
     * Every mail asks for the branding, a login code included: a logo with the wrong owner after a restore must not keep
     * members out.
     */
    #[Test]
    public function it_leaves_out_and_logs_a_logo_it_cannot_read(): void
    {
        $images = new InMemoryBrandImages();
        $images->unreadable = new IOException('Failed to read file.');
        $settings = new InMemorySettingRepository();
        $settings->add(Setting::of('association.name', 'Northside Watch'));
        $settings->add(Setting::of('brand.logo', $images->store(BrandImageKind::Logo, TestImages::png(600, 200))));
        $logger = new RecordingLogger();

        $branding = new SettingsBranding($settings, $images, $logger)->now();

        $this->assertSame(['Northside Watch', null], [$branding->associationName(), $branding->mailLogo()]);
        $this->assertCount(1, $logger->lines());
        $this->assertStringStartsWith('[error] Mail logo not read, the mail goes without it: ' . IOException::class, $logger->lines()[0]);
    }
}
