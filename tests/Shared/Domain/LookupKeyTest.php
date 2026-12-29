<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain;

use App\Shared\Domain\InvalidName;
use App\Shared\Domain\LookupKey;
use App\Shared\Domain\NameHoldsSecret;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LookupKeyTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function spellingsOfJose(): iterable
    {
        yield 'accent' => ['José'];
        yield 'no accent' => ['Jose'];
        yield 'upper case' => ['JOSE'];
        yield 'upper case with accent' => ['JOSÉ'];
    }

    #[DataProvider('spellingsOfJose')]
    #[Test]
    public function it_ignores_case_and_accents(string $name): void
    {
        $key = LookupKey::fromName($name);

        $this->assertSame('jose', $key->value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function spacedNames(): iterable
    {
        yield 'double space' => ['Jan  H.'];
        yield 'leading and trailing spaces' => ['  Jan H. '];
        yield 'tab' => ["Jan\tH."];
    }

    #[DataProvider('spacedNames')]
    #[Test]
    public function it_counts_a_run_of_whitespace_as_one_space(string $name): void
    {
        $key = LookupKey::fromName($name);

        $this->assertSame('jan h', $key->value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function spellingsOfJanH(): iterable
    {
        yield 'with a full stop' => ['Jan H.'];
        yield 'without' => ['jan h'];
        yield 'with a hyphen and an apostrophe' => ["Jan-'H"];
    }

    #[DataProvider('spellingsOfJanH')]
    #[Test]
    public function it_ignores_punctuation(string $name): void
    {
        $key = LookupKey::fromName($name);

        $this->assertSame('jan h', $key->value);
    }

    #[Test]
    public function it_keeps_a_letter_that_does_not_decompose_into_base_and_accent(): void
    {
        $key = LookupKey::fromName('Søren');

        $this->assertSame('søren', $key->value);
    }

    /**
     * The column of the key is as long as that of the name, and a Hangul syllable decomposes into up to three letters.
     */
    #[Test]
    public function it_makes_a_key_no_longer_than_a_name_in_hangul(): void
    {
        $key = LookupKey::fromName('한글');

        $this->assertSame('한글', $key->value);
    }

    /**
     * U+1D160 is one character that decomposes into three, and its parts do not compose into one.
     */
    #[Test]
    public function it_takes_a_key_that_just_fits_its_column(): void
    {
        $key = LookupKey::fromName(\str_repeat("\u{1D160}", 33) . 'a');

        $this->assertSame(100, \mb_strlen($key->value));
    }

    #[Test]
    public function it_refuses_a_name_whose_key_is_longer_than_its_column(): void
    {
        $this->expectException(InvalidName::class);

        LookupKey::fromName(\str_repeat("\u{1D160}", 33) . 'ab');
    }

    /**
     * Whoever reads the name could use the secret.
     */
    #[Test]
    public function it_refuses_a_name_that_holds_a_secret_of_the_app(): void
    {
        $this->expectException(NameHoldsSecret::class);

        LookupKey::fromName('Jan bpt_' . \str_repeat('0a', 32));
    }

    #[Test]
    public function it_refuses_invalid_utf8(): void
    {
        $this->expectException(InvalidName::class);

        LookupKey::fromName("Jos\xC3\x28");
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function blankNames(): iterable
    {
        yield 'empty' => [''];
        yield 'only whitespace' => [" \t "];
        yield 'only punctuation' => ['...'];
    }

    #[DataProvider('blankNames')]
    #[Test]
    public function it_refuses_a_name_without_anything_to_key(string $name): void
    {
        $this->expectException(InvalidName::class);

        LookupKey::fromName($name);
    }

    #[DataProvider('blankNames')]
    #[Test]
    public function it_searches_nothing_for_a_term_without_anything_to_key(string $term): void
    {
        $this->assertNull(LookupKey::forSearch($term));
    }

    #[Test]
    public function it_searches_the_key_of_a_term(): void
    {
        $this->assertSame('jan h', LookupKey::forSearch(' Jan H. ')?->value);
    }

    #[Test]
    public function it_refuses_a_search_in_invalid_utf8(): void
    {
        $this->expectException(InvalidName::class);

        LookupKey::forSearch("Jos\xC3\x28");
    }
}
