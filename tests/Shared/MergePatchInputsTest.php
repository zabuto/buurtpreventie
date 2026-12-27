<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use App\Membership\UseCase\ChangeMember\ChangeMember;
use App\Membership\UseCase\ChangeOwnContactDetails\ChangeOwnContactDetails;
use App\Patrol\UseCase\ChangeMeetingPoint\ChangeMeetingPoint;
use App\Patrol\UseCase\ChangeOutcome\ChangeOutcome;
use App\Patrol\UseCase\ChangeRound\ChangeRound;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

/**
 * A merge patch validates only the groups of the fields sent. The id of what it changes is in no group of its own, so
 * a sequence that leaves out the group of the input itself lets any text through to the handler.
 */
#[Group('integration')]
final class MergePatchInputsTest extends TestCase
{
    /**
     * @return iterable<string, array{object, string}>
     */
    public static function inputsWithAnIdThatIsNone(): iterable
    {
        yield 'ChangeMember' => [new ChangeMember('17'), 'memberId'];
        yield 'ChangeOwnContactDetails' => [new ChangeOwnContactDetails(memberId: '17'), 'memberId'];
        yield 'ChangeMeetingPoint' => [new ChangeMeetingPoint('17'), 'meetingPointId'];
        yield 'ChangeOutcome' => [new ChangeOutcome('17'), 'outcomeId'];
        yield 'ChangeRound' => [new ChangeRound('17'), 'roundId'];
    }

    #[DataProvider('inputsWithAnIdThatIsNone')]
    #[Test]
    public function it_refuses_an_id_that_is_no_uuid(object $input, string $field): void
    {
        $violations = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator()->validate($input);

        $this->assertCount(1, $violations);
        $this->assertSame($field, $violations->get(0)->getPropertyPath());
    }
}
