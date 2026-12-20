<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain;

use App\Shared\Domain\LocalTime;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * In 2026 summer time starts on 29 March, in Europe/Amsterdam.
 */
final class LocalTimeTest extends TestCase
{
    /**
     * @return iterable<string, array{DateTimeImmutable|null, string|null}>
     */
    public static function instants(): iterable
    {
        yield 'winter time' => [new DateTimeImmutable('2026-01-15T11:30:00+00:00'), '2026-01-15T12:30:00+01:00'];
        yield 'summer time' => [new DateTimeImmutable('2026-07-15T11:30:00+00:00'), '2026-07-15T13:30:00+02:00'];
        yield 'another zone than UTC' => [new DateTimeImmutable('2026-07-15T06:30:00-05:00'), '2026-07-15T13:30:00+02:00'];
        yield 'no instant' => [null, null];
    }

    #[DataProvider('instants')]
    #[Test]
    public function it_writes_an_instant_as_iso_8601_with_the_local_offset_and_none_as_null(?DateTimeImmutable $instant, ?string $expected): void
    {
        $this->assertSame($expected, LocalTime::iso($instant));
    }
}
