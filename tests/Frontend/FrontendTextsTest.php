<?php

declare(strict_types=1);

namespace App\Tests\Frontend;

use App\Tests\Support\FrontendFiles;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The scripts name a text by its key, 'login.title', directly or through a table; a key that no file has shows as the
 * key itself. A count picks between a key ending in .one and one ending in .other, so the scripts name it without.
 */
#[Group('integration')]
final class FrontendTextsTest extends TestCase
{
    #[Test]
    public function every_text_a_script_asks_for_exists(): void
    {
        $missing = \array_values(\array_diff(self::keysInScripts(), self::keysInTexts()));

        $this->assertNotSame([], self::keysInScripts());
        $this->assertSame([], $missing);
    }

    #[Test]
    public function every_text_has_a_script_that_shows_it(): void
    {
        $unused = \array_values(\array_diff(self::keysInTexts(), self::keysInScripts()));

        $this->assertSame([], $unused);
    }

    /**
     * @return list<string>
     */
    private static function keysInScripts(): array
    {
        $scripts = \implode("\n", FrontendFiles::withExtension('js'));
        \preg_match_all("/'([a-z][a-z_]*\.[a-z_]+)'/", $scripts, $matches);

        return \array_values(\array_unique($matches[1]));
    }

    /**
     * @return list<string>
     */
    private static function keysInTexts(): array
    {
        /** @var array<string, string> $texts */
        $texts = \json_decode(FrontendFiles::withExtension('json')['i18n/nl.json'] ?? '{}', true, flags: \JSON_THROW_ON_ERROR);
        $keys = \array_map(static fn(string $key): string => (string) \preg_replace('/\.(one|other)$/', '', $key), \array_keys($texts));

        return \array_values(\array_unique($keys));
    }
}
