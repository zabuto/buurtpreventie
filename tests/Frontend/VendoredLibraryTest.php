<?php

declare(strict_types=1);

namespace App\Tests\Frontend;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The frontend has no build step or package manager, so vendor.json is the only record of where a library came from.
 * An edited library, or one without an entry, would ship to every walker without a trace.
 */
#[Group('integration')]
final class VendoredLibraryTest extends TestCase
{
    private const string DIRECTORY = __DIR__ . '/../../frontend/vendor';

    #[Test]
    public function every_library_has_the_hash_of_its_verified_download(): void
    {
        $files = \glob(self::DIRECTORY . '/*.js');
        $this->assertIsArray($files);

        $hashes = [];
        foreach ($files as $file) {
            $hashes[\basename($file)] = \hash_file('sha256', $file);
        }

        $this->assertNotSame([], $hashes);
        $this->assertSame($this->recordedHashes(), $hashes);
    }

    /**
     * @return array<string, string>
     */
    private function recordedHashes(): array
    {
        /** @var array<string, array{file: string, sha256: string}> $libraries */
        $libraries = \json_decode((string) \file_get_contents(self::DIRECTORY . '/vendor.json'), true, flags: \JSON_THROW_ON_ERROR);

        $recorded = \array_column($libraries, 'sha256', 'file');
        \ksort($recorded);

        return $recorded;
    }
}
