<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence;

use App\Patrol\Infrastructure\Persistence\DoctrineRoundRepository;
use App\Tests\Database\TestDatabase;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\TransactionRequiredException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

#[Group('database')]
final class DoctrineRoundRepositoryLockTest extends KernelTestCase
{
    /**
     * Each statement is a transaction of its own then, and the lock is gone before the caller reads the round.
     */
    #[Test]
    public function it_refuses_to_lock_a_round_outside_a_transaction(): void
    {
        TestDatabase::require();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $this->expectException(TransactionRequiredException::class);

        new DoctrineRoundRepository($entityManager)->getForUpdate(Uuid::v7());
    }
}
