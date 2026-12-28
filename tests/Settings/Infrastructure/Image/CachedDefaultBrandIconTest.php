<?php

declare(strict_types=1);

namespace App\Tests\Settings\Infrastructure\Image;

use App\Settings\Domain\Color;
use App\Settings\Domain\DefaultBrandIcon;
use App\Settings\Infrastructure\Image\CachedDefaultBrandIcon;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * Drawing the icon takes a large part of a second, and anyone can ask for it without a login.
 */
final class CachedDefaultBrandIconTest extends TestCase
{
    #[Test]
    public function it_draws_an_icon_once_per_size_and_colour(): void
    {
        $drawing = new class implements DefaultBrandIcon {
            /** @var list<string> */
            public array $drawn = [];

            #[Override]
            public function png(int $size, Color $primary): string
            {
                return $this->drawn[] = $size . ' ' . $primary->hex;
            }
        };
        $icon = new CachedDefaultBrandIcon($drawing, new ArrayAdapter());
        $blue = Color::fromHex('#0b4f6c');
        $purple = Color::fromHex('#7a1f5c');

        $icons = [$icon->png(32, $blue), $icon->png(32, $blue), $icon->png(192, $blue), $icon->png(32, $purple)];

        $this->assertSame(['32 #0b4f6c', '32 #0b4f6c', '192 #0b4f6c', '32 #7a1f5c'], $icons);
        $this->assertSame(['32 #0b4f6c', '192 #0b4f6c', '32 #7a1f5c'], $drawing->drawn);
    }
}
