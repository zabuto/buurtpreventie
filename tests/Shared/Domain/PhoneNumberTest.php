<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain;

use App\Shared\Domain\InvalidPhoneNumber;
use App\Shared\Domain\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PhoneNumberTest extends TestCase
{
    #[Test]
    public function it_trims_and_collapses_spaces(): void
    {
        $phone = PhoneNumber::fromString('  06  1234 5678 ');

        $this->assertSame('06 1234 5678', $phone->value);
    }

    /**
     * A number copied from a web page or a contact card often holds a no-break space.
     */
    #[Test]
    public function it_takes_a_no_break_space_as_a_space(): void
    {
        $phone = PhoneNumber::fromString("06\u{00A0}1234\u{202F}5678");

        $this->assertSame('06 1234 5678', $phone->value);
    }

    #[Test]
    public function it_accepts_an_international_number(): void
    {
        $phone = PhoneNumber::fromString('+31 (0)6-12345678');

        $this->assertSame('+31 (0)6-12345678', $phone->value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNumbers(): iterable
    {
        yield 'letters' => ['06 1234 abcd'];
        yield 'too few digits' => ['12345'];
        yield 'plus sign inside' => ['06+12345678'];
        yield 'empty' => ['  '];
        yield 'invalid UTF-8' => ["06 1234 5678\xC3"];
    }

    #[DataProvider('invalidNumbers')]
    #[Test]
    public function it_refuses_what_is_not_a_phone_number(string $number): void
    {
        $this->expectException(InvalidPhoneNumber::class);

        PhoneNumber::fromString($number);
    }
}
