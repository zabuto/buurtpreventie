<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence;

use App\Patrol\Infrastructure\Persistence\DoctrineBuddyMailings;
use App\Tests\Database\TestDatabase;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * One mail a day per member; the local day of 15 November 2026 runs from 14 November 23:00 to 15 November 23:00 in UTC.
 */
#[Group('database')]
final class DoctrineBuddyMailingsTest extends KernelTestCase
{
    private const string FIRST = '2026-11-15T21:00:00+00:00';

    private DoctrineBuddyMailings $mailings;

    #[Override]
    protected function setUp(): void
    {
        TestDatabase::require();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->mailings = new DoctrineBuddyMailings($entityManager);
    }

    /**
     * @return iterable<string, array{string, bool, string}>
     */
    public static function secondMoments(): iterable
    {
        yield 'the same moment' => [self::FIRST, false, self::FIRST];
        yield 'the last second of the local day' => ['2026-11-15T22:59:59+00:00', false, self::FIRST];
        yield 'the first second of the next local day' => ['2026-11-15T23:00:00+00:00', true, '2026-11-15T23:00:00+00:00'];
    }

    #[DataProvider('secondMoments')]
    #[Test]
    public function it_gives_a_member_one_mail_per_local_calendar_day(string $second, bool $expected, string $lastSentAt): void
    {
        $member = Uuid::v7();

        $claims = [
            $this->mailings->claim($member, new DateTimeImmutable(self::FIRST)),
            $this->mailings->claim($member, new DateTimeImmutable($second)),
        ];

        $this->assertSame([true, $expected], $claims);
        $this->assertEquals([$member->toRfc4122() => new DateTimeImmutable($lastSentAt)], $this->mailings->lastSentAt([$member]));
    }

    #[Test]
    public function it_tells_the_last_mail_of_the_members_asked_for_only(): void
    {
        $mailed = Uuid::v7();
        $this->mailings->claim($mailed, new DateTimeImmutable(self::FIRST));
        $this->mailings->claim(Uuid::v7(), new DateTimeImmutable(self::FIRST));

        $moments = $this->mailings->lastSentAt([$mailed, Uuid::v7()]);

        $this->assertEquals([$mailed->toRfc4122() => new DateTimeImmutable(self::FIRST)], $moments);
    }

    #[Test]
    public function it_forgets_the_mail_of_one_member(): void
    {
        [$gone, $kept] = [Uuid::v7(), Uuid::v7()];
        $this->mailings->claim($gone, new DateTimeImmutable(self::FIRST));
        $this->mailings->claim($kept, new DateTimeImmutable(self::FIRST));

        $this->mailings->forget($gone);

        $this->assertSame([$kept->toRfc4122()], \array_keys($this->mailings->lastSentAt([$gone, $kept])));
    }
}
