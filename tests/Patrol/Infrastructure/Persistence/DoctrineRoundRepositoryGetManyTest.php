<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence;

use App\Patrol\Domain\Round\Round;
use App\Patrol\Infrastructure\Persistence\DoctrineRoundRepository;
use App\Tests\Database\TestDatabase;
use App\Tests\Patrol\Domain\Round\RoundFixture;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * The query behind the start of each round in GET /me/activity.
 */
#[Group('database')]
final class DoctrineRoundRepositoryGetManyTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private DoctrineRoundRepository $repository;

    #[Override]
    protected function setUp(): void
    {
        TestDatabase::require();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
        $this->repository = new DoctrineRoundRepository($entityManager);
    }

    #[Test]
    public function it_gets_the_rounds_it_knows_and_skips_an_unknown_id(): void
    {
        $first = $this->stored();
        $second = $this->stored();
        $this->stored();
        $this->entityManager->clear();

        $found = $this->repository->getMany([$second, Uuid::v7(), $first]);

        $this->assertEqualsCanonicalizing(
            [$first->toRfc4122(), $second->toRfc4122()],
            \array_map(static fn(Round $round): string => $round->id()->toRfc4122(), $found),
        );
    }

    #[Test]
    public function it_gets_no_rounds_for_no_ids(): void
    {
        $this->assertSame([], $this->repository->getMany([]));
    }

    private function stored(): Uuid
    {
        $round = RoundFixture::withWalkers(Uuid::v7(), 1);
        $this->repository->add($round);
        $this->entityManager->flush();

        return $round->id();
    }
}
