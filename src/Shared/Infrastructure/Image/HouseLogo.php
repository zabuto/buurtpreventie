<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Image;

use GdImage;

/**
 * The logo of the app, a house in white lines as in the screen designs (docs/design/), on the primary colour of an
 * association. Drawn with GD, because the colour is a setting. The house stays inside the middle 80 %, the part a phone
 * always shows of an icon.
 */
final readonly class HouseLogo
{
    private const int SIZE = 512;

    /** GD draws without smoothing, so the drawing is four times as large and shrinks to its size. */
    private const int CANVAS = 4 * self::SIZE;

    /** The drawing has 32 units on each side. */
    private const int UNIT = self::CANVAS / 32;

    public function __construct(
        private string $primary,
    ) {
    }

    /**
     * On a rounded square, clear outside it: a PNG of 512 pixels.
     */
    public function logo(): string
    {
        $image = $this->canvas(isClear: true);
        self::roundedSquare($image, $this->primary($image));

        return self::png(self::house($image));
    }

    /**
     * On a full square, as a phone cuts an icon to its own shape: a PNG of 512 pixels.
     */
    public function icon(): string
    {
        return self::png(self::house($this->canvas(isClear: false)));
    }

    /**
     * Transparent pixels carry the primary colour too: shrinking mixes them into the edge, where black would show.
     */
    private function canvas(bool $isClear): GdImage
    {
        $image = \imagecreatetruecolor(self::CANVAS, self::CANVAS);
        \imagealphablending($image, enable: false);
        \imagefilledrectangle($image, 0, 0, self::CANVAS - 1, self::CANVAS - 1, $this->primary($image, $isClear));

        return $image;
    }

    private static function roundedSquare(GdImage $image, int $color): void
    {
        self::rectangle($image, [10, 1, 22, 31], $color);
        self::rectangle($image, [1, 10, 31, 22], $color);
        foreach ([[10, 10], [22, 10], [10, 22], [22, 22]] as [$cornerX, $cornerY]) {
            self::dot($image, $cornerX, $cornerY, 18, $color);
        }
    }

    /**
     * Lines of two units: the walls and roof with round corners, the door with square ones.
     */
    private static function house(GdImage $image): GdImage
    {
        $white = (int) \imagecolorallocate($image, 255, 255, 255);
        $corners = [[9, 17.5], [16, 11], [23, 17.5], [23, 24], [9, 24]];
        foreach ($corners as $index => [$x, $y]) {
            self::line($image, [$x, $y], $corners[($index + 1) % \count($corners)], $white);
            self::dot($image, $x, $y, 2, $white);
        }

        self::rectangle($image, [12.5, 18.5, 19.5, 20.5], $white);
        self::rectangle($image, [12.5, 18.5, 14.5, 24], $white);
        self::rectangle($image, [17.5, 18.5, 19.5, 24], $white);

        return $image;
    }

    /**
     * A line of two units as a shape, because GD cuts the ends of a thick slanting line straight.
     *
     * @param array{float|int, float|int} $from
     * @param array{float|int, float|int} $to
     */
    private static function line(GdImage $image, array $from, array $to, int $color): void
    {
        [$x, $y] = $from;
        [$endX, $endY] = $to;
        $length = \hypot($endX - $x, $endY - $y);
        [$halfWidthX, $halfWidthY] = [($y - $endY) / $length, ($endX - $x) / $length];
        \imagefilledpolygon(
            $image,
            \array_map(self::point(...), [
                $x + $halfWidthX,
                $y + $halfWidthY,
                $endX + $halfWidthX,
                $endY + $halfWidthY,
                $endX - $halfWidthX,
                $endY - $halfWidthY,
                $x - $halfWidthX,
                $y - $halfWidthY,
            ]),
            $color,
        );
    }

    /**
     * @param array{float|int, float|int, float|int, float|int} $sides left, top, right and bottom
     */
    private static function rectangle(GdImage $image, array $sides, int $color): void
    {
        [$left, $top, $right, $bottom] = $sides;
        \imagefilledrectangle($image, self::point($left), self::point($top), self::point($right) - 1, self::point($bottom) - 1, $color);
    }

    private static function dot(GdImage $image, float $x, float $y, int $diameter, int $color): void
    {
        \imagefilledellipse($image, self::point($x), self::point($y), $diameter * self::UNIT, $diameter * self::UNIT, $color);
    }

    private static function point(float $units): int
    {
        return (int) \round($units * self::UNIT);
    }

    private static function png(GdImage $drawing): string
    {
        $image = \imagecreatetruecolor(self::SIZE, self::SIZE);
        \imagealphablending($image, enable: false);
        \imagesavealpha($image, enable: true);
        \imagecopyresampled($image, $drawing, 0, 0, 0, 0, self::SIZE, self::SIZE, self::CANVAS, self::CANVAS);

        $stream = \fopen('php://memory', 'w+b');
        \assert(false !== $stream, 'A memory stream always opens.');
        \imagepng($image, $stream);
        \rewind($stream);

        return (string) \stream_get_contents($stream);
    }

    private function primary(GdImage $image, bool $isClear = false): int
    {
        $rgb = (int) \hexdec(\ltrim($this->primary, '#'));

        return (int) \imagecolorallocatealpha($image, ($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF, $isClear ? 127 : 0);
    }
}
