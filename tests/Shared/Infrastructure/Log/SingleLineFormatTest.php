<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Log;

use App\Shared\Infrastructure\Log\SingleLineFormat;
use ArrayObject;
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

    #[Test]
    public function it_fills_in_the_values_of_the_message(): void
    {
        $line = new SingleLineFormat()('notice', '{count} mails, {none}, {list}', ['count' => 3, 'none' => null, 'list' => new ArrayObject()], false);

        $this->assertSame('[notice] 3 mails, , [ArrayObject]', $line);
    }

    #[Test]
    public function it_starts_with_the_moment_where_the_log_adds_none(): void
    {
        $line = new SingleLineFormat()('notice', 'Refused', []);

        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d \[notice\] Refused\z/', $line);
    }
}
