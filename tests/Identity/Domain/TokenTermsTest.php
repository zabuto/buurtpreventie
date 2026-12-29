<?php

declare(strict_types=1);

namespace App\Tests\Identity\Domain;

use App\Identity\Domain\TokenScope;
use App\Identity\Domain\TokenTerms;
use App\Shared\Domain\NameHoldsSecret;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TokenTermsTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function namesWithASecret(): iterable
    {
        yield 'an API token' => ['bpt_' . \str_repeat('0a', 32)];
        yield 'an invitation' => ['bpi_' . \str_repeat('0a', 32)];
        yield 'a token inside a text' => ['Script bpt_' . \str_repeat('0a', 32) . ' (old)'];
    }

    /**
     * The admin reads the name in the list of tokens, and it stands in a mail.
     */
    #[DataProvider('namesWithASecret')]
    #[Test]
    public function it_refuses_a_name_that_holds_a_secret(string $name): void
    {
        $this->expectException(NameHoldsSecret::class);

        new TokenTerms($name, [TokenScope::Read], new DateTimeImmutable('2027-11-01T00:00:00+00:00'));
    }

    #[Test]
    public function it_takes_a_name_with_the_prefix_of_a_token_alone(): void
    {
        $terms = new TokenTerms(' My bpt_ token ', [TokenScope::Read], new DateTimeImmutable('2027-11-01T00:00:00+00:00'));

        $this->assertSame('My bpt_ token', $terms->name);
    }
}
