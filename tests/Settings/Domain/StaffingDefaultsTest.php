<?php

declare(strict_types=1);

namespace App\Tests\Settings\Domain;

use App\Settings\Domain\StaffingDefaults;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StaffingDefaultsTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int}>
     */
    public static function invalidPairs(): iterable
    {
        yield 'maximum below the minimum' => [3, 2];
        yield 'minimum below two' => [1, 7];
    }

    #[DataProvider('invalidPairs')]
    #[Test]
    public function it_refuses_an_impossible_pair(int $minimum, int $maximum): void
    {
        $this->expectException(InvalidArgumentException::class);

        new StaffingDefaults($minimum, $maximum);
    }

    #[Test]
    public function it_accepts_a_maximum_equal_to_the_minimum(): void
    {
        $defaults = new StaffingDefaults(2, 2);

        $this->assertSame([2, 2], [$defaults->minimumWalkers, $defaults->maximumWalkers]);
    }
}
