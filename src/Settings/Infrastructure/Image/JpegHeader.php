<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Image;

/**
 * The size a JPEG promises and the scans it holds, read by walking its markers from the first to the last. The walk is
 * strict, as readers differ in how they get past a broken marker: getimagesizefromstring() could read one size and the
 * decoder another. A decoder passes over the whole image once per scan, however few bytes the scan takes.
 */
final readonly class JpegHeader
{
    private const string START = "\xFF\xD8";
    private const string SEGMENT = '/\G\xFF++([\xC0-\xCF\xDA-\xFE])(..)/s';
    private const string SCAN = "\xDA";
    private const string END = '/\G(?:\xFF++\xD9|$)/D';

    /** The first marker after the data of a scan: an escaped FF and the restart markers belong to that data. */
    private const string AFTER_SCAN = '/\xFF[^\x00\xFF\xD0-\xD7]/';

    /** Every start of a frame; C4, C8 and CC between them mean something else. */
    private const string FRAMES = "\xC0\xC1\xC2\xC3\xC5\xC6\xC7\xC9\xCA\xCB\xCD\xCE\xCF";

    private function __construct(
        public int $width,
        public int $height,
        public int $scans,
    ) {
    }

    /**
     * @return self|null null for content that is no sequence of JPEG markers with exactly one frame
     */
    public static function of(string $content): ?self
    {
        if (!\str_starts_with($content, self::START)) {
            return null;
        }

        $offset = \strlen(self::START);
        $frame = null;
        $scans = 0;
        while (1 === \preg_match(self::SEGMENT, $content, $segment, offset: $offset)) {
            [$head, $marker, $length] = $segment;
            $data = $offset + \strlen($head);
            $offset = $data + self::number($length) - 2;
            if ($offset < $data || $offset > \strlen($content)) {
                return null;
            }

            if (\str_contains(self::FRAMES, $marker)) {
                if (null !== $frame) {
                    return null;
                }
                $frame = \substr($content, $data, $offset - $data);
            }

            if (self::SCAN === $marker) {
                ++$scans;
                $offset = self::afterScan($content, $offset);
            }
        }

        return null === $frame || \strlen($frame) < 5 || 1 !== \preg_match(self::END, $content, offset: $offset)
            ? null
            : new self(self::number(\substr($frame, 3, 2)), self::number(\substr($frame, 1, 2)), $scans);
    }

    private static function afterScan(string $content, int $offset): int
    {
        return 1 === \preg_match(self::AFTER_SCAN, $content, $marker, \PREG_OFFSET_CAPTURE, $offset) ? $marker[0][1] : \strlen($content);
    }

    /**
     * @param string $bytes two bytes, the high one first
     */
    private static function number(string $bytes): int
    {
        return (\ord($bytes[0]) << 8) | \ord($bytes[1]);
    }
}
