<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use RuntimeException;

/**
 * The bundle and vendor.json, which records where the bundle came from.
 */
final readonly class VendorFolder
{
    private const string ORIGIN = 'vendor.json';

    public function __construct(
        private string $directory,
    ) {
    }

    /**
     * @throws RuntimeException when no bundle is in place
     */
    public function version(): string
    {
        $file = $this->directory . '/' . self::ORIGIN;
        $origin = \is_file($file) ? \json_decode((string) \file_get_contents($file), true) : null;
        $lit = \is_array($origin) ? $origin['lit'] ?? null : null;
        $version = \is_array($lit) ? $lit['version'] ?? null : null;

        return \is_string($version) ? $version : throw new RuntimeException('vendor.json names no Lit version.');
    }

    public function store(LitRelease $release, LitBundle $bundle): void
    {
        $this->write(LitBundle::FILE, $bundle->contents);
        $this->write(
            self::ORIGIN,
            \json_encode(
                ['lit' => [
                    'file' => LitBundle::FILE,
                    'version' => $release->version,
                    'commit' => $release->commit,
                    'source' => $bundle->source,
                    'sha256' => $bundle->hash(),
                    'released' => $release->published->format('Y-m-d'),
                ]],
                \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR,
            )
                . "\n",
        );
    }

    private function write(string $file, string $contents): void
    {
        if (\strlen($contents) !== \file_put_contents($this->directory . '/' . $file, $contents)) {
            throw new RuntimeException(\sprintf('%s could not be written.', $file));
        }
    }
}
