<?php

declare(strict_types=1);

namespace App\Tests\Workflows;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The browser tests are divided over jobs, one engine and one part each. An engine or a part without a job runs nowhere,
 * while CI stays green.
 */
#[Group('integration')]
final class BrowserJobMatrixTest extends TestCase
{
    #[Test]
    public function every_engine_of_the_browser_tests_has_a_job(): void
    {
        $config = (string) \file_get_contents(__DIR__ . '/../browser/playwright.config.js');
        $this->assertSame(1, \preg_match('/^const ENGINES = \[(.+)\];$/m', $config, $match));
        \preg_match_all("/'(\\w+)'/", $match[1], $engines);

        $this->assertEqualsCanonicalizing($engines[1], self::matrix('engine'));
    }

    #[Test]
    public function every_part_of_an_engine_has_a_job(): void
    {
        $parts = self::matrix('part');
        $count = \count($parts);

        $this->assertSame(\array_map(static fn(int $part): string => \sprintf('%d of %d', $part, $count), \range(1, $count)), $parts);
    }

    /**
     * @return non-empty-list<string>
     */
    private static function matrix(string $dimension): array
    {
        $strategy = (CiWorkflow::jobs()['browser'] ?? [])['strategy'] ?? null;
        self::assertIsArray($strategy);
        $matrix = $strategy['matrix'] ?? null;
        self::assertIsArray($matrix);
        $values = $matrix[$dimension] ?? null;
        self::assertIsArray($values);
        self::assertNotEmpty($values);
        self::assertContainsOnlyString($values);

        return \array_values($values);
    }
}
