<?php

declare(strict_types=1);

namespace App\Tests\Frontend;

use App\Tests\Support\FrontendFiles;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * A walker opens the app outside, on a phone with a poor connection. Without a build step nothing removes what a screen
 * does not need, so the size of everything together is the limit.
 */
#[Group('integration')]
final class AppShellSizeTest extends TestCase
{
    private const int LIMIT = 100_000;

    #[Test]
    public function the_pages_styles_and_scripts_stay_under_a_hundred_kilobytes_compressed(): void
    {
        $files = FrontendFiles::withExtension('html', 'css', 'js');
        $files['vendor/lit-core.min.js'] = (string) \file_get_contents(FrontendFiles::ROOT . '/vendor/lit-core.min.js');

        $bytes = \array_sum(\array_map(static fn(string $contents): int => \strlen((string) \gzencode($contents)), $files));

        $this->assertArrayHasKey('index.html', $files);
        $this->assertLessThan(self::LIMIT, $bytes);
    }
}
