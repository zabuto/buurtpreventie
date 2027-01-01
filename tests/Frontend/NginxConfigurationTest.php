<?php

declare(strict_types=1);

namespace App\Tests\Frontend;

use App\Tests\Support\FrontendHeaders;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * nginx ignores frontend/.htaccess, so a host copies its rules from docs/operations.md. An installation on nginx gets
 * a weaker policy than one on Apache when the two differ.
 */
#[Group('integration')]
final class NginxConfigurationTest extends TestCase
{
    private const string PROJECT_ROOT = __DIR__ . '/../..';

    #[Test]
    public function the_nginx_example_gives_the_headers_of_the_htaccess(): void
    {
        \preg_match_all('/^\s*add_header (\S+) "([^"]*)" always;$/m', self::example(), $matches);

        $this->assertSame(FrontendHeaders::all(), \array_combine($matches[1], $matches[2]));
    }

    /**
     * nginx compresses text/html without being told, and warns about a list that names it.
     */
    #[Test]
    public function the_nginx_example_compresses_the_types_of_the_htaccess(): void
    {
        $htaccess = (string) \file_get_contents(self::PROJECT_ROOT . '/frontend/.htaccess');

        $this->assertSame(
            self::types('/AddOutputFilterByType DEFLATE text\/html (.+)$/m', $htaccess),
            self::types('/gzip_types (.+);$/m', self::example()),
        );
    }

    /**
     * @return list<string>
     */
    private static function types(string $pattern, string $configuration): array
    {
        self::assertSame(1, \preg_match($pattern, $configuration, $match));

        return \explode(' ', $match[1] ?? '');
    }

    private static function example(): string
    {
        $document = (string) \file_get_contents(self::PROJECT_ROOT . '/docs/operations.md');
        self::assertSame(1, \preg_match('/^```nginx\n(.+?)^```$/ms', $document, $match), 'docs/operations.md has no nginx example.');

        return $match[1];
    }
}
