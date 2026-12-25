<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Log;

use App\Shared\Infrastructure\Log\SingleLineFormat;
use ArrayObject;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SingleLineFormatTest extends TestCase
{
    #[Test]
    public function it_keeps_a_line_break_a_client_sent_inside_the_line(): void
    {
        $line = new SingleLineFormat()('warning', "Unknown: a\r\n[notice] b {name}", ['name' => "c\nd"], false);

        $this->assertSame('[warning] Unknown: a\r\n[notice] b c\nd', $line);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function namesFromAClient(): iterable
    {
        yield 'a control character above ASCII' => ["a\u{9B}b", 'a\\302\\233b'];
        yield 'a line separator' => ["a\u{2028}b", 'a\\342\\200\\250b'];
        yield 'a paragraph separator' => ["a\u{2029}b", 'a\\342\\200\\251b'];
        yield 'letters above ASCII' => ['Zoë à Łódź', 'Zoë à Łódź'];
        yield 'bytes that are no UTF-8' => ["a\xFFb", "a\xFFb"];
    }

    #[DataProvider('namesFromAClient')]
    #[Test]
    public function it_shows_what_breaks_a_line_as_codes_and_leaves_other_text_alone(string $name, string $shown): void
    {
        $line = new SingleLineFormat()('notice', $name, [], false);

        $this->assertSame('[notice] ' . $shown, $line);
    }

    #[Test]
    public function it_fills_in_the_values_of_the_message(): void
    {
        $line = new SingleLineFormat()(
            'notice',
            '{count} mails, {none}, {list}, {at}',
            [
                'count' => 3,
                'none' => null,
                'list' => new ArrayObject(),
                'at' => new DateTimeImmutable('2026-11-16T10:00:00+00:00'),
            ],
            false,
        );

        $this->assertSame('[notice] 3 mails, , [ArrayObject], 2026-11-16T10:00:00+00:00', $line);
    }

    #[Test]
    public function it_starts_with_the_moment_where_the_log_adds_none(): void
    {
        $line = new SingleLineFormat()('notice', 'Refused', []);

        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d \[notice\] Refused\z/', $line);
    }
}
