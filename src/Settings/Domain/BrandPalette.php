<?php

declare(strict_types=1);

namespace App\Settings\Domain;

/**
 * The four brand colours. Links stand on the page and on a card, so each colour is checked against the one of the two
 * that gives it less contrast: the page in light mode, which is darker than a white card, and a card in dark mode, which
 * is lighter than the page. One colour cannot serve both: 4.5:1 against the light page needs a relative luminance below 0.17,
 * against #121212 at least 0.20.
 *
 * The primary colour carries text, links and buttons with text in the background colour, so it needs 4.5:1; the
 * accent marks borders and focus, which WCAG 1.4.11 sets at 3:1.
 */
final readonly class BrandPalette
{
    public const string LIGHT_BACKGROUND = '#ffffff';
    public const string LIGHT_PAGE = '#f6f7f9';
    public const string DARK_BACKGROUND = '#121212';
    private const float TEXT = 4.5;
    private const float GRAPHICS = 3.0;

    /**
     * @throws InsufficientContrast for the first colour without enough contrast against its background
     */
    public function __construct(
        public Color $primary,
        public Color $accent,
        public Color $primaryDark,
        public Color $accentDark,
    ) {
        $light = Color::fromHex(self::LIGHT_PAGE);
        $dark = Color::fromHex(self::DARK_BACKGROUND);

        self::require(SettingName::PrimaryColor, $primary, $light, self::TEXT);
        self::require(SettingName::AccentColor, $accent, $light, self::GRAPHICS);
        self::require(SettingName::PrimaryDarkColor, $primaryDark, $dark, self::TEXT);
        self::require(SettingName::AccentDarkColor, $accentDark, $dark, self::GRAPHICS);
    }

    public static function default(): self
    {
        return new self(Color::fromHex('#1f5f8b'), Color::fromHex('#c2410c'), Color::fromHex('#8cc4e8'), Color::fromHex('#fb923c'));
    }

    private static function require(SettingName $setting, Color $color, Color $background, float $required): void
    {
        $ratio = $color->contrastWith($background);
        if ($ratio < $required) {
            throw new InsufficientContrast($setting, $ratio, $required);
        }
    }
}
