<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence;

use App\Patrol\Infrastructure\Persistence\DoctrineBuddyMailDays;
use App\Shared\Domain\LocalDay;
use App\Tests\Database\TestDatabase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The local day of 15 November 2026 runs from 14 November 23:00 to 15 November 23:00 in UTC.
 */
#[Group('database')]
final class DoctrineBuddyMailDaysTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function secondMoments(): iterable
    {
        yield 'the first second of the local day' => ['2026-11-14T23:00:00+00:00', false];
        yield 'the last second of the local day' => ['2026-11-15T22:59:59+00:00', false];
        yield 'the last second of the day before' => ['2026-11-14T22:59:59+00:00', true];
        yield 'the first second of the next local day' => ['2026-11-15T23:00:00+00:00', true];
    }

    #[DataProvider('secondMoments')]
    #[Test]
    public function it_gives_each_local_calendar_day_one_turn(string $second, bool $expected): void
    {
        TestDatabase::require();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $days = new DoctrineBuddyMailDays($entityManager->getConnection());

        $claims = [
            $days->claim(LocalDay::of(new DateTimeImmutable('2026-11-15T08:00:00+00:00'))),
            $days->claim(LocalDay::of(new DateTimeImmutable($second))),
        ];

        $this->assertSame([true, $expected], $claims);
    }
}
