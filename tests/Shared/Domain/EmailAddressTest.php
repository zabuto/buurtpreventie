<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain;

use App\Shared\Domain\EmailAddress;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mime\Address;

final class EmailAddressTest extends TestCase
{
    #[Test]
    public function it_stores_the_address_trimmed_and_in_lower_case(): void
    {
        $address = EmailAddress::fromString(' Sam@Example.org ');

        $this->assertSame('sam@example.org', $address->value);
    }

    #[Test]
    public function it_keeps_accents_so_an_address_with_and_without_one_stays_distinct(): void
    {
        $address = EmailAddress::fromString('José@Example.org');

        $this->assertSame('josé@example.org', $address->value);
    }

    #[Test]
    public function it_refuses_invalid_utf8(): void
    {
        $this->expectException(InvalidArgumentException::class);

        EmailAddress::fromString("jos\xC3\x28@example.org");
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unusualAddresses(): iterable
    {
        yield 'tag and apostrophe' => ["sam.o'neil+rounds@example.org"];
        yield 'hyphens and digits' => ['a-1@mail-2.example.org'];
        yield 'accents in both parts' => ['josé@café.example'];
        yield 'host without a dot' => ['admin@localhost'];
    }

    /**
     * The mailer throws on an address it cannot use, long after the member who typed it got an answer.
     */
    #[DataProvider('unusualAddresses')]
    #[Test]
    public function it_accepts_an_unusual_address_the_mailer_takes(string $address): void
    {
        $value = EmailAddress::fromString($address)->value;

        $this->assertSame([$address, $address], [$value, new Address($value)->getAddress()]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformedAddresses(): iterable
    {
        yield 'empty' => [''];
        yield 'only spaces' => ['   '];
        yield 'no at sign' => ['example.org'];
        yield 'no local part' => ['@example.org'];
        yield 'no domain' => ['sam@'];
        yield 'space inside' => ['an ke@example.org'];
        yield 'two at signs' => ['sam@home@example.org'];
        yield 'two dots in the local part' => ['sam..smit@example.org'];
        yield 'dot at the start' => ['.sam@example.org'];
        yield 'dot before the at sign' => ['sam.@example.org'];
        yield 'comma in the local part' => ['sam,smit@example.org'];
        yield 'two dots in the domain' => ['sam@example..org'];
        yield 'dot at the end' => ['sam@example.org.'];
        yield 'hyphen at the start of the domain' => ['sam@-example.org'];
        yield 'longer than 180 characters in lower case' => [\str_repeat('İ', 100) . '@example.org'];
        yield 'line break at the end of a name' => ["sam@example.org\nx"];
    }

    #[DataProvider('malformedAddresses')]
    #[Test]
    public function it_refuses_a_malformed_address(string $address): void
    {
        $this->expectException(InvalidArgumentException::class);

        EmailAddress::fromString($address);
    }
}
