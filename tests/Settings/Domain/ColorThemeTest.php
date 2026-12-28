<?php

declare(strict_types=1);

namespace App\Tests\Settings\Domain;

use App\Settings\Domain\Color;
use App\Settings\Domain\ColorTheme;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ColorThemeTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function palettes(): iterable
    {
        yield 'blue' => ['blue', ['#1d4ed8', '#1e3a8a', '#93b4fc', '#dbe5ff']];
        yield 'taupe' => ['taupe', ['#6b5248', '#2e221d', '#d4b3a5', '#f5ece8']];
        yield 'green' => ['green', ['#3f6b2f', '#1b2e1f', '#a3cc8c', '#eef5e6']];
        yield 'purple' => ['purple', ['#6e2c82', '#2a0e33', '#cfa6dc', '#f4e9f7']];
        yield 'grey' => ['grey', ['#2e2e33', '#111114', '#d4d4d9', '#ffffff']];
        yield 'custom starts from blue' => ['custom', ['#1d4ed8', '#1e3a8a', '#93b4fc', '#dbe5ff']];
    }

    /**
     * @param list<string> $colors
     */
    #[Test]
    #[DataProvider('palettes')]
    public function it_holds_a_primary_and_an_accent_colour_for_light_and_dark_mode(string $theme, array $colors): void
    {
        $palette = ColorTheme::from($theme)->palette();

        $this->assertSame($colors, [$palette->primary->hex, $palette->accent->hex, $palette->primaryDark->hex, $palette->accentDark->hex]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function themes(): iterable
    {
        foreach (ColorTheme::values() as $theme) {
            yield $theme => [$theme];
        }
    }

    /**
     * The grey areas of the app (#eef0f3 and #262b32) give a colour less contrast than the page and the card that a
     * colour of the association itself is checked against, so a theme is held to them as well.
     */
    #[Test]
    #[DataProvider('themes')]
    public function it_is_readable_on_every_background_and_as_a_button(string $theme): void
    {
        $palette = ColorTheme::from($theme)->palette();

        $lowest = [
            'text in light mode' => self::lowestContrast($palette->primary, '#f6f7f9', '#eef0f3', '#ffffff'),
            'text in dark mode' => self::lowestContrast($palette->primaryDark, '#121418', '#1c2026', '#262b32'),
            'focus in light mode' => self::lowestContrast($palette->accent, '#f6f7f9', '#eef0f3', '#ffffff'),
            'focus in dark mode' => self::lowestContrast($palette->accentDark, '#121418', '#1c2026', '#262b32'),
        ];

        $this->assertGreaterThanOrEqual(4.5, $lowest['text in light mode'], 'text in light mode');
        $this->assertGreaterThanOrEqual(4.5, $lowest['text in dark mode'], 'text in dark mode');
        $this->assertGreaterThanOrEqual(3.0, $lowest['focus in light mode'], 'focus in light mode');
        $this->assertGreaterThanOrEqual(3.0, $lowest['focus in dark mode'], 'focus in dark mode');
    }

    private static function lowestContrast(Color $color, string $first, string ...$others): float
    {
        $ratios = \array_map(static fn(string $background): float => $color->contrastWith(Color::fromHex($background)), $others);

        return \min([$color->contrastWith(Color::fromHex($first)), ...$ratios]);
    }
}
