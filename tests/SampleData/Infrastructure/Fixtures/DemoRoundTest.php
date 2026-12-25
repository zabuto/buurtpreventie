<?php

declare(strict_types=1);

namespace App\Tests\SampleData\Infrastructure\Fixtures;

use App\SampleData\Infrastructure\Fixtures\DemoRound;
use App\SampleData\Infrastructure\Fixtures\Neighbourhood;
use App\SampleData\Infrastructure\Fixtures\PatrolSteps;
use App\SampleData\Infrastructure\Fixtures\SampleMember;
use App\Shared\Domain\Actor;
use App\Shared\Domain\Role;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Symfony\Component\Uid\Uuid;

final class DemoRoundTest extends TestCase
{
    #[Test]
    public function it_draws_a_remarks_note_from_the_whole_list(): void
    {
        $random = new Randomizer(new Mt19937(seed: 1));
        $neighbourhood = $this->neighbourhood();

        $notes = [];
        for ($index = 0; $index < 300; ++$index) {
            $round = DemoRound::draw($random, $index, $neighbourhood);
            if (PatrolSteps::REMARKS === $round->outcome) {
                $notes[] = $round->note;
            }
        }

        $this->assertCount(3, \array_unique($notes));
    }

    /**
     * A full round refuses one more walker, which would stop the loading halfway with the database emptied.
     */
    #[Test]
    public function it_draws_a_walker_who_leaves_again_only_for_a_round_with_room(): void
    {
        $random = new Randomizer(new Mt19937(seed: 1));
        $neighbourhood = $this->neighbourhood();

        $buddiesWithLeaver = [];
        for ($index = 0; $index < 3000; ++$index) {
            $round = DemoRound::draw($random, $index, $neighbourhood);
            if (null !== $round->leaver) {
                $buddiesWithLeaver[] = \count($round->buddies);
            }
        }

        $this->assertNotSame([], $buddiesWithLeaver);
        $this->assertLessThan(6, \max($buddiesWithLeaver));
    }

    private function neighbourhood(): Neighbourhood
    {
        $walkers = \array_map(static fn(int $number): SampleMember => self::member((string) $number, Role::Walker), \range(1, 9));

        return new Neighbourhood(
            self::member('coordinator', Role::Walker, Role::Coordinator),
            $walkers,
            ['meeting-point'],
            [PatrolSteps::NOTHING_TO_REPORT => 'nothing', PatrolSteps::REMARKS => 'remarks', PatrolSteps::INCIDENT => 'incident'],
        );
    }

    private static function member(string $id, Role ...$roles): SampleMember
    {
        return new SampleMember($id, new Actor(Uuid::v7(), \array_values($roles)));
    }
}
