<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain;

use App\Patrol\UseCase\ChangeRound\ChangeRound;
use App\Shared\Domain\Unchanged;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UnchangedTest extends TestCase
{
    #[Test]
    public function it_validates_the_input_itself_and_the_fields_that_carry_a_value_or_null(): void
    {
        $input = new ChangeRound('0193a000-0000-7000-8000-000000000001', startNote: null);

        $this->assertSame([['ChangeRound', 'roundId', 'startNote']], Unchanged::validationGroups($input));
    }
}
