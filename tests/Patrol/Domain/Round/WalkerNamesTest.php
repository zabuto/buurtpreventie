<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Domain\Round;

use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\StaffingRule;
use App\Patrol\Domain\Round\WalkerNames;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\MemberProfile;
use App\Tests\Shared\Fake\FixedMemberDirectory;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class WalkerNamesTest extends TestCase
{
    private const string CREATED_AT = '2026-11-01T12:00:00+00:00';

    #[Test]
    public function it_gives_the_names_per_round_in_the_order_the_walkers_signed_up(): void
    {
        $fay = Uuid::v7();
        $noah = Uuid::v7();
        $first = $this->round($noah, $fay);
        $second = $this->round($fay);
        $names = new WalkerNames(new FixedMemberDirectory([
            FixedMemberDirectory::activeProfile($fay, 'Fay T.'),
            FixedMemberDirectory::activeProfile($noah, 'Noah P.'),
        ]));

        $perRound = $names->perRound([$first, $second]);

        $this->assertSame(
            [
                $first->id()->toRfc4122() => ['Noah P.', 'Fay T.'],
                $second->id()->toRfc4122() => ['Fay T.'],
            ],
            $perRound,
        );
    }

    /**
     * A deactivated member keeps a display name in the directory, an erased one has none, and an unknown id has no
     * profile at all.
     */
    #[Test]
    public function it_leaves_out_walkers_who_are_inactive_erased_or_unknown(): void
    {
        $fay = Uuid::v7();
        $deactivated = Uuid::v7();
        $erased = Uuid::v7();
        $round = $this->round($deactivated, $erased, Uuid::v7(), $fay);
        $names = new WalkerNames(new FixedMemberDirectory([
            FixedMemberDirectory::activeProfile($fay, 'Fay T.'),
            new MemberProfile($deactivated, 'Noah P.', 'Noah Parker', null, active: false),
            new MemberProfile($erased, null, null, null, active: false),
        ]));

        $perRound = $names->perRound([$round]);

        $this->assertSame([$round->id()->toRfc4122() => ['Fay T.']], $perRound);
    }

    /**
     * A lookup per round makes a list slower with every round in it.
     */
    #[Test]
    public function it_asks_the_directory_once_for_all_rounds(): void
    {
        $directory = $this->createMock(MemberDirectory::class);
        $directory->expects($this->once())->method('profilesOf')->willReturn([]);

        new WalkerNames($directory)->perRound([$this->round(Uuid::v7()), $this->round(Uuid::v7())]);
    }

    private function round(Uuid $firstWalker, Uuid ...$others): Round
    {
        $round = Round::plan(
            new RoundStart(new DateTimeImmutable('2026-11-16T20:00:00+00:00')),
            $firstWalker,
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 4),
            new DateTimeImmutable(self::CREATED_AT),
        );
        foreach ($others as $walker) {
            $round->signUp($walker, new DateTimeImmutable(self::CREATED_AT));
        }

        return $round;
    }
}
