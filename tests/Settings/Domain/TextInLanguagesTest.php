<?php

declare(strict_types=1);

namespace App\Tests\Settings\Domain;

use App\Settings\Domain\TextInLanguages;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TextInLanguagesTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<array{language: string, text: string}>}>
     */
    public static function texts(): iterable
    {
        yield 'no code' => ["Bel 112.\n\nBlijf rustig.", [['language' => 'nl', 'text' => "Bel 112.\n\nBlijf rustig."]]];
        yield 'one code' => [
            "Bel 112.\nBlijf rustig.\n\n[en]\nCall 112.\n\nStay calm.",
            [['language' => 'nl', 'text' => "Bel 112.\nBlijf rustig."], ['language' => 'en', 'text' => "Call 112.\n\nStay calm."]],
        ];
        yield 'more codes, one of a language the app does not speak' => [
            "Bel 112.\n[en]\nCall 112.\n[uk]\nДзвоніть 112.\n[nl]\nBlijf rustig.",
            [
                ['language' => 'nl', 'text' => 'Bel 112.'],
                ['language' => 'en', 'text' => 'Call 112.'],
                ['language' => 'uk', 'text' => 'Дзвоніть 112.'],
                ['language' => 'nl', 'text' => 'Blijf rustig.'],
            ],
        ];
        yield 'code on the first line' => ["[en]\nCall 112.", [['language' => 'en', 'text' => 'Call 112.']]];
        yield 'code between spaces nobody sees' => ["  [en]\t\nCall 112.", [['language' => 'en', 'text' => 'Call 112.']]];
        yield 'code on the last line' => ["Bel 112.\n[en]", [['language' => 'nl', 'text' => 'Bel 112.']]];
        yield 'code right under another' => [
            "Bel 112.\n[en]\n\n[de]\nRufen Sie 112 an.",
            [['language' => 'nl', 'text' => 'Bel 112.'], ['language' => 'de', 'text' => 'Rufen Sie 112 an.']],
        ];
        yield 'nothing but a code' => ['[en]', []];
    }

    /**
     * @param list<array{language: string, text: string}> $parts
     */
    #[Test]
    #[DataProvider('texts')]
    public function it_gives_each_part_the_language_of_the_code_above_it(string $text, array $parts): void
    {
        $this->assertSame($parts, TextInLanguages::partsOf($text, 'nl'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function typingErrors(): iterable
    {
        yield 'code of three letters' => ['[eng]'];
        yield 'two letters that name no language' => ['[xx]'];
        yield 'capitals' => ['[EN]'];
        yield 'code in a sentence' => ['[en] Call 112.'];
        yield 'no brackets' => ['en'];
    }

    /**
     * What is no code stays in view, so the admin sees the typing error.
     */
    #[Test]
    #[DataProvider('typingErrors')]
    public function it_keeps_a_line_that_is_no_language_code_as_text(string $line): void
    {
        $text = "Bel 112.\n" . $line . "\nCall 112.";

        $this->assertSame([['language' => 'nl', 'text' => $text]], TextInLanguages::partsOf($text, 'nl'));
    }
}
