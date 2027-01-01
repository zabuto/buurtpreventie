<?php

declare(strict_types=1);

namespace App\Settings\Domain;

/**
 * The four brand colours. Links stand on the page and on a card, so each colour is checked against the one of the two
 * that gives it less contrast: the page in light mode, which is darker than a white card, and a card in dark mode, which
 * is lighter than the page. One colour cannot serve both: 4.5:1 against the light page needs a relative luminance below 0.17,
 * against a dark card at least 0.24.
 *
 * The primary colour carries text, links and buttons with text in the background colour, so it needs 4.5:1; the
 * accent marks borders and focus, which WCAG 1.4.11 sets at 3:1.
 */
final readonly class BrandPalette
{
    public const string LIGHT_BACKGROUND = '#ffffff';
    public const string DARKEST_LIGHT_SURFACE = '#f6f7f9';
    public const string LIGHTEST_DARK_SURFACE = '#1c2026';
    private const float TEXT_RATIO = 4.5;
    private const float GRAPHICS_RATIO = 3.0;

    /**
     * @throws InsufficientContrast for the first colour without enough contrast against its background
     */
    public function __construct(
        public Color $primary,
        public Color $accent,
        public Color $primaryDark,
        public Color $accentDark,
    ) {
        $light = Color::fromHex(self::DARKEST_LIGHT_SURFACE);
        $dark = Color::fromHex(self::LIGHTEST_DARK_SURFACE);

        self::requireContrast(SettingName::PrimaryColor, $primary, $light, self::TEXT_RATIO);
        self::requireContrast(SettingName::AccentColor, $accent, $light, self::GRAPHICS_RATIO);
        self::requireContrast(SettingName::PrimaryDarkColor, $primaryDark, $dark, self::TEXT_RATIO);
        self::requireContrast(SettingName::AccentDarkColor, $accentDark, $dark, self::GRAPHICS_RATIO);
    }

    private static function requireContrast(SettingName $setting, Color $color, Color $background, float $required): void
    {
        $ratio = $color->contrastWith($background);
        if ($ratio < $required) {
            throw new InsufficientContrast($setting, $ratio, $required);
        }
    }
}
