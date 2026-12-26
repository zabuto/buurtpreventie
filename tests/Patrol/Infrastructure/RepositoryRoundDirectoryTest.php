<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure;

use App\Patrol\Infrastructure\RepositoryRoundDirectory;
use App\Tests\Patrol\Domain\Round\RoundFixture;
use App\Tests\Patrol\Fake\InMemoryRoundRepository;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class RepositoryRoundDirectoryTest extends TestCase
{
    #[Test]
    public function it_gives_the_start_of_each_round_by_id_and_leaves_out_a_round_that_is_gone(): void
    {
        $rounds = new InMemoryRoundRepository();
        $round = RoundFixture::withWalkers(Uuid::v7(), 1);
        $rounds->add($round);
        $rounds->add(RoundFixture::withWalkers(Uuid::v7(), 1));

        $starts = new RepositoryRoundDirectory($rounds)->startsOf([$round->id(), Uuid::v7()]);

        $this->assertEquals([$round->id()->toRfc4122() => new DateTimeImmutable('2026-11-20T21:00:00+00:00')], $starts);
    }
}
