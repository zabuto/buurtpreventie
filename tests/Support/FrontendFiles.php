<?php

declare(strict_types=1);

namespace App\Tests\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The files of the frontend that this project writes itself: everything but frontend/vendor.
 */
final readonly class FrontendFiles
{
    public const string ROOT = __DIR__ . '/../../frontend';

    /**
     * @param array<string, string> $files contents by path
     *
     * @return list<string> the paths of the files that hold a match
     */
    public static function matching(string $pattern, array $files): array
    {
        return \array_keys(\array_filter($files, static fn(string $contents): bool => 1 === \preg_match($pattern, $contents)));
    }

    /**
     * @return array<string, string> contents by path within frontend/, sorted by path
     */
    public static function withExtension(string ...$extensions): array
    {
        $contents = [];
        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::ROOT, FilesystemIterator::SKIP_DOTS)) as $file) {
            $path = \substr($file->getPathname(), \strlen(self::ROOT) + 1);
            if (\in_array($file->getExtension(), $extensions, strict: true) && !\str_starts_with($path, 'vendor/')) {
                $contents[$path] = (string) \file_get_contents($file->getPathname());
            }
        }
        \ksort($contents);

        return $contents;
    }
}
