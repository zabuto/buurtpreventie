<?php

declare(strict_types=1);

namespace App\Tests\Settings\Domain;

use App\Settings\Domain\ContactLinks;
use App\Settings\Domain\EmergencyNumberAsContactLink;
use App\Settings\Domain\InvalidContactLink;
use App\Settings\Domain\InvalidSetting;
use App\Shared\Domain\RuleViolationDetails;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ContactLinksTest extends TestCase
{
    #[Test]
    public function it_gives_the_stored_rows_in_the_order_of_the_admin_and_in_one_form(): void
    {
        $links = ContactLinks::of([
            ['name' => " Neighbourhood \n group ", 'link' => ' https://signal.group/#CjQKIBYlH4b3Xy6c ', 'explanation' => ' Share  what you see. '],
            ['link' => '14  0123', 'name' => 'Call the council'],
            self::report(explanation: 'Something broken?'),
        ]);

        $this->assertSame(
            [
                ['name' => 'Neighbourhood group', 'link' => 'https://signal.group/#CjQKIBYlH4b3Xy6c', 'explanation' => 'Share what you see.'],
                ['name' => 'Call the council', 'link' => '14 0123', 'explanation' => null],
                ['name' => 'Report', 'link' => 'https://example.org/report', 'explanation' => 'Something broken?'],
            ],
            ContactLinks::rowsIn($links->toJson()),
        );
    }

    /**
     * @return iterable<string, array{int<0, 5>}>
     */
    public static function allowedCounts(): iterable
    {
        yield 'none' => [0];
        yield 'five' => [5];
    }

    /**
     * @param int<0, 5> $count
     */
    #[Test]
    #[DataProvider('allowedCounts')]
    public function it_takes_up_to_five_rows(int $count): void
    {
        $links = ContactLinks::of(\array_fill(0, $count, self::report()));

        $this->assertCount($count, ContactLinks::rowsIn($links->toJson()));
    }

    #[Test]
    public function it_refuses_a_sixth_row(): void
    {
        $this->expectException(InvalidSetting::class);

        ContactLinks::of(\array_fill(0, 6, self::report()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function links(): iterable
    {
        yield 'web address' => ['https://example.org/report?place=1'];
        yield 'invitation to a WhatsApp group' => ['https://chat.whatsapp.com/AbCdEfGhIjKlMnOpQrStUv'];
        yield 'number of five digits, 14 with an area code of three' => ['14 099'];
        yield 'number of six digits, 14 with an area code of four' => ['14 0123'];
        yield 'mobile number with a country code' => ['+31 (0)6 1234-5678'];
        yield 'number that holds 112' => ['0900-1120'];
    }

    #[Test]
    #[DataProvider('links')]
    public function it_takes_an_https_address_or_a_phone_number(string $link): void
    {
        $links = ContactLinks::of([self::report(link: $link)]);

        $this->assertSame([$link], \array_column(ContactLinks::rowsIn($links->toJson()), 'link'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedLinks(): iterable
    {
        yield 'nothing' => [' '];
        yield 'http' => ['http://example.org/report'];
        yield 'user name in front of the host' => ['https://example.org@example.com/'];
        yield 'user name and password' => ['https://user:pass@example.org/'];
        yield 'no host' => ['https:///report'];
        yield 'script' => ['javascript:alert(1)'];
        yield 'tel address' => ['tel:140123'];
        yield 'number of four digits' => ['14 09'];
        yield 'letters in a number' => ['0900-REPORT'];
        yield 'plus inside a number' => ['06+12345678'];
        yield 'number without digits' => ['( ) -'];
        yield 'web address longer than 255 characters' => ['https://example.org/' . \str_repeat('a', 236)];
    }

    #[Test]
    #[DataProvider('refusedLinks')]
    public function it_names_the_row_with_a_link_that_leads_nowhere_safe(string $link): void
    {
        $refusal = $this->refusalOf([self::report(), self::report(link: $link)]);

        $this->assertInstanceOf(InvalidContactLink::class, $refusal);
        $this->assertSame(['field' => 'contactLinks[1][link]'], $refusal->details());
    }

    #[Test]
    public function it_takes_a_web_address_of_255_characters(): void
    {
        $address = 'https://example.org/' . \str_repeat('a', 235);

        $links = ContactLinks::of([self::report(link: $address)]);

        $this->assertSame([$address], \array_column(ContactLinks::rowsIn($links->toJson()), 'link'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function emergencyNumbers(): iterable
    {
        yield 'plain' => ['112'];
        yield 'with spaces' => [' 1 1 2 '];
        yield 'with a hyphen' => ['1-12'];
        yield 'with a plus' => ['+112'];
    }

    /**
     * The app has one button for 112 of its own, so a second way to call it has a refusal that says so.
     */
    #[Test]
    #[DataProvider('emergencyNumbers')]
    public function it_refuses_112_with_a_reason_of_its_own(string $number): void
    {
        $refusal = $this->refusalOf([self::report(), self::report(), self::report(link: $number)]);

        $this->assertInstanceOf(EmergencyNumberAsContactLink::class, $refusal);
        $this->assertSame(['field' => 'contactLinks[2][link]'], $refusal->details());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refusedTexts(): iterable
    {
        yield 'no name' => [['link' => 'https://example.org/report'], 'contactLinks[0][name]'];
        yield 'no link' => [['name' => 'Report'], 'contactLinks[0][link]'];
        yield 'misspelled explanation' => [[...self::report(), 'explaination' => 'Share what you see.'], 'contactLinks[0][explaination]'];
        yield 'number as name' => [[...self::report(), 'name' => 5], 'contactLinks[0][name]'];
        yield 'list as link' => [[...self::report(), 'link' => []], 'contactLinks[0][link]'];
        yield 'switch as explanation' => [[...self::report(), 'explanation' => false], 'contactLinks[0][explanation]'];
        yield 'empty name' => [self::report(name: ''), 'contactLinks[0][name]'];
        yield 'name of whitespace, with a no-break space' => [self::report(name: " \u{A0} "), 'contactLinks[0][name]'];
        yield 'name of 41 characters' => [self::report(name: \str_repeat('ë', 41)), 'contactLinks[0][name]'];
        yield 'explanation of 101 characters' => [self::report(explanation: \str_repeat('ë', 101)), 'contactLinks[0][explanation]'];
    }

    /**
     * @param array<string, mixed> $row
     */
    #[Test]
    #[DataProvider('refusedTexts')]
    public function it_names_the_field_that_is_unknown_empty_too_long_or_no_text(array $row, string $field): void
    {
        $refusal = $this->refusalOf([$row]);

        $this->assertInstanceOf(InvalidContactLink::class, $refusal);
        $this->assertSame(['field' => $field], $refusal->details());
    }

    #[Test]
    public function it_takes_a_name_of_40_and_an_explanation_of_100_characters(): void
    {
        $row = ['name' => \str_repeat('ë', 40), 'link' => 'https://example.org/report', 'explanation' => \str_repeat('ë', 100)];

        $this->assertSame([$row], ContactLinks::rowsIn(ContactLinks::of([$row])->toJson()));
    }

    #[Test]
    public function it_gives_null_for_an_empty_explanation(): void
    {
        $links = ContactLinks::of([self::report(explanation: ' ')]);

        $this->assertSame([null], \array_column(ContactLinks::rowsIn($links->toJson()), 'explanation'));
    }

    /**
     * @return array{name: string, link: string, explanation: ?string}
     */
    private static function report(string $name = 'Report', string $link = 'https://example.org/report', ?string $explanation = null): array
    {
        return ['name' => $name, 'link' => $link, 'explanation' => $explanation];
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function refusalOf(array $rows): ?RuleViolationDetails
    {
        try {
            ContactLinks::of($rows);
        } catch (InvalidContactLink|EmergencyNumberAsContactLink $refusal) {
            return $refusal;
        }

        return null;
    }
}
