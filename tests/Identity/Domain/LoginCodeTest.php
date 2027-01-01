<?php

declare(strict_types=1);

namespace App\Tests\Identity\Domain;

use App\Identity\Domain\LoginCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LoginCodeTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function typedCodes(): iterable
    {
        yield 'as sent' => ['48291375'];
        yield 'in two groups, as the mail shows it' => ['4829 1375'];
        yield 'with a hyphen' => ['4829-1375'];
        yield 'with spaces around it, as pasted' => ["  4829 1375\n"];
        yield 'with a non-breaking space' => ["4829\u{00A0}1375"];
    }

    #[DataProvider('typedCodes')]
    #[Test]
    public function it_reads_a_typed_code_without_spaces_and_hyphens(string $typed): void
    {
        $this->assertSame('48291375', LoginCode::typed($typed));
    }

    #[Test]
    public function it_shows_a_code_in_two_groups_of_four(): void
    {
        $this->assertSame('4829 1375', LoginCode::shown('48291375'));
    }
}
