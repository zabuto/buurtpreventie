<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Domain\Round;

use App\Patrol\Domain\Round\InvalidStaffingRule;
use App\Patrol\Domain\Round\StaffingRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class StaffingRuleTest extends TestCase
{
    #[Test]
    public function it_refuses_a_maximum_below_the_minimum(): void
    {
        $this->expectException(InvalidStaffingRule::class);

        new StaffingRule(minimumWalkers: 3, maximumWalkers: 2);
    }

    #[Test]
    public function it_accepts_a_maximum_equal_to_the_minimum(): void
    {
        $rule = new StaffingRule(minimumWalkers: 2, maximumWalkers: 2);

        $this->assertSame([2, 2], [$rule->minimumWalkers, $rule->maximumWalkers]);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function minimumsBelowTwo(): iterable
    {
        yield 'one' => [1];
        yield 'zero' => [0];
        yield 'negative' => [-1];
    }

    #[DataProvider('minimumsBelowTwo')]
    #[Test]
    public function it_refuses_a_minimum_below_two(int $minimum): void
    {
        $this->expectException(InvalidStaffingRule::class);

        new StaffingRule(minimumWalkers: $minimum, maximumWalkers: 7);
    }
}
