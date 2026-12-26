<?php

declare(strict_types=1);

namespace App\Tests\SampleData\Infrastructure\Fixtures;

use App\SampleData\Infrastructure\Fixtures\SampleBrand;
use GdImage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The drawing has 32 units on each side: a house in white lines, with its left wall at 9 and its door from 13.5 to 18.5.
 */
final class SampleBrandTest extends TestCase
{
    private const string BLUE = '#1d4ed8';
    private const string WHITE = '#ffffff';

    #[Test]
    public function it_draws_the_logo_as_a_house_on_a_rounded_square(): void
    {
        $logo = self::image(new SampleBrand(self::BLUE)->logo());

        $this->assertSame(
            [512, 512, 'clear', self::BLUE, self::WHITE, self::WHITE, self::WHITE, self::BLUE, self::BLUE],
            [
                \imagesx($logo),
                \imagesy($logo),
                self::at($logo, 1.5, 1.5),
                self::at($logo, 16.0, 2.0),
                self::at($logo, 9.0, 21.0),
                self::at($logo, 16.0, 11.0),
                self::at($logo, 13.5, 22.0),
                self::at($logo, 11.3, 21.0),
                self::at($logo, 16.0, 22.0),
            ],
        );
    }

    /** A phone cuts an icon to its own shape, and a clear corner would show as black or white there. */
    #[Test]
    public function it_fills_the_icon_to_its_corners(): void
    {
        $icon = self::image(new SampleBrand(self::BLUE)->icon());

        $this->assertSame(
            [512, 512, self::BLUE, self::BLUE, self::WHITE],
            [\imagesx($icon), \imagesy($icon), self::at($icon, 0.1, 0.1), self::at($icon, 31.9, 31.9), self::at($icon, 9.0, 21.0)],
        );
    }

    private static function image(string $png): GdImage
    {
        $image = \imagecreatefromstring($png);
        \assert($image instanceof GdImage, 'The brand is a PNG.');

        return $image;
    }

    private static function at(GdImage $image, float $x, float $y): string
    {
        $color = \imagecolorat($image, (int) ($x * 16), (int) ($y * 16));
        \assert(false !== $color, 'The point lies inside the image.');

        return 127 === (($color >> 24) & 0x7F) ? 'clear' : \sprintf('#%06x', $color & 0xFF_FF_FF);
    }
}
