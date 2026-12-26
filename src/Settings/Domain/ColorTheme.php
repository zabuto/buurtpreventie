<?php

declare(strict_types=1);

namespace App\Settings\Domain;

use App\Shared\Domain\BackedEnumValues;

/**
 * The colours an association picks in one choice, for light and dark mode at once. The stored setting names the theme
 * and not its colours, so a corrected theme reaches every association with an update.
 */
enum ColorTheme: string
{
    use BackedEnumValues;

    case Blue = 'blue';
    case Taupe = 'taupe';
    case Green = 'green';
    case Purple = 'purple';
    case Grey = 'grey';

    /** The association sets the colours itself. */
    case Custom = 'custom';

    public const self DEFAULT = self::Blue;

    /**
     * @throws InvalidSetting for a theme that does not exist
     */
    public static function fromSetting(string $value): self
    {
        return self::tryFrom($value) ?? throw new InvalidSetting(SettingName::ColorTheme->value, 'There is no such theme.');
    }

    /**
     * For custom colours: what counts for each colour the association leaves open.
     */
    public function palette(): BrandPalette
    {
        [$primary, $accent, $primaryDark, $accentDark] = match ($this) {
            self::Blue, self::Custom => ['#1d4ed8', '#1e3a8a', '#93b4fc', '#dbe5ff'],
            self::Taupe => ['#6b5248', '#2e221d', '#d4b3a5', '#f5ece8'],
            self::Green => ['#3f6b2f', '#1b2e1f', '#a3cc8c', '#eef5e6'],
            self::Purple => ['#6e2c82', '#2a0e33', '#cfa6dc', '#f4e9f7'],
            self::Grey => ['#2e2e33', '#111114', '#d4d4d9', '#ffffff'],
        };

        return new BrandPalette(Color::fromHex($primary), Color::fromHex($accent), Color::fromHex($primaryDark), Color::fromHex($accentDark));
    }
}
