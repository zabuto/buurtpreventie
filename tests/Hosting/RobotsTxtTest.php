<?php

declare(strict_types=1);

namespace App\Tests\Hosting;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The app is for members only: a login page in a search engine only shows which association uses it.
 */
#[Group('integration')]
final class RobotsTxtTest extends TestCase
{
    #[Test]
    public function robots_txt_keeps_every_crawler_out_of_every_page(): void
    {
        $this->assertStringEqualsFile(__DIR__ . '/../../public/robots.txt', "User-agent: *\nDisallow: /\n");
    }
}
