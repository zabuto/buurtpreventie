<?php

declare(strict_types=1);

namespace App\Tests\Settings\Infrastructure\Image;

use App\Settings\Infrastructure\Image\JpegHeader;
use App\Tests\Settings\Fake\TestImages;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Another reader of the same file may get past a broken marker in its own way, so only a file without one is read.
 */
final class JpegHeaderTest extends TestCase
{
    private const string START = "\xFF\xD8";
    private const string FRAME = "\xFF\xC0\x00\x0B\x08\x00\x10\x00\x20\x01\x01\x11\x00";
    private const string SCAN = "\xFF\xDA\x00\x08\x01\x01\x00\x00\x3F\x00";
    private const string END = "\xFF\xD9";

    /**
     * @return iterable<string, array{string, array{int, int, int}}>
     */
    public static function readable(): iterable
    {
        yield 'one from GD' => [TestImages::jpeg(300, 200), [300, 200, 1]];
        yield 'one with an Exif segment' => [TestImages::jpegWithLocation(300, 200), [300, 200, 1]];
        yield 'one with several scans' => [TestImages::jpegWithScans(300, 200, 12), [300, 200, 12]];
        yield 'an escaped FF and a restart marker in a scan' => [self::START . self::FRAME . self::SCAN . "a\xFF\x00b\xFF\xD0c" . self::END, [32, 16, 1]];
        yield 'fill bytes before a marker' => [self::START . "\xFF\xFF" . self::FRAME . self::SCAN . 'ab' . self::END, [32, 16, 1]];
        yield 'a scan cut short' => [self::START . self::FRAME . self::SCAN . 'ab', [32, 16, 1]];
        yield 'other content after the end' => [self::START . self::FRAME . self::SCAN . 'ab' . self::END . 'more', [32, 16, 1]];
    }

    /**
     * @param array{int, int, int} $expected width, height and scans
     */
    #[DataProvider('readable')]
    #[Test]
    public function it_reads_the_size_and_the_scans(string $content, array $expected): void
    {
        $header = JpegHeader::of($content);

        $this->assertSame($expected, [$header?->width, $header?->height, $header?->scans]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unreadable(): iterable
    {
        yield 'nothing' => [''];
        yield 'a PNG' => [TestImages::png(10, 10)];
        yield 'a start alone' => [self::START];
        yield 'no frame' => [self::START . self::SCAN . 'ab' . self::END];
        yield 'two frames' => [self::START . self::FRAME . self::FRAME . self::SCAN . 'ab' . self::END];
        yield 'a second frame between two scans' => [self::START . self::FRAME . self::SCAN . 'ab' . self::FRAME . self::SCAN . 'ab' . self::END];
        yield 'an escaped FF between two segments' => [self::START . "\xFF\x00" . self::FRAME . self::SCAN . 'ab' . self::END];
        yield 'loose bytes between two segments' => [self::START . 'x' . self::FRAME . self::SCAN . 'ab' . self::END];
        yield 'loose bytes after the frame' => [self::START . self::FRAME . 'x' . self::SCAN . 'ab' . self::END];
        yield 'a segment shorter than its own length' => [self::START . "\xFF\xE1\x00\x01" . self::FRAME . self::SCAN . 'ab' . self::END];
        yield 'a segment past the end of the file' => [self::START . self::FRAME . "\xFF\xE1\xFF\xFF" . self::SCAN . 'ab' . self::END];
        yield 'a frame too short for a size' => [self::START . "\xFF\xC0\x00\x04\x08\x00" . self::SCAN . 'ab' . self::END];
    }

    #[DataProvider('unreadable')]
    #[Test]
    public function it_reads_nothing_from_markers_that_do_not_follow_each_other(string $content): void
    {
        $this->assertNull(JpegHeader::of($content));
    }
}
