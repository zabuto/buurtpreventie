<?php

declare(strict_types=1);

namespace App\Tests\Membership\Infrastructure\Persistence;

use App\Membership\Domain\Member;
use App\Membership\Domain\MemberDetails;
use App\Membership\Infrastructure\Persistence\DoctrineMemberRepository;
use App\Shared\Domain\EmailAddress;
use App\Tests\Database\TestDatabase;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * That the read waits for another transaction is shown by ConcurrentMemberTest.
 */
#[Group('database')]
final class DoctrineMemberRepositoryForUpdateTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private DoctrineMemberRepository $repository;

    #[Override]
    protected function setUp(): void
    {
        TestDatabase::require();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
        $this->repository = new DoctrineMemberRepository($entityManager);
    }

    #[Test]
    public function it_reads_a_member_for_an_update_afresh(): void
    {
        $jan = $this->stored();
        $this->entityManager->getConnection()->executeStatement('UPDATE member SET address = ? WHERE id = ?', ['1 Station Road', $jan->id()->toBinary()]);

        $read = $this->entityManager->wrapInTransaction(fn(): Member => $this->repository->getForUpdate($jan->id()));

        $this->assertSame('1 Station Road', $read->address());
    }

    /**
     * A handler that changes the member and then runs another one on the same member keeps its own change.
     */
    #[Test]
    public function it_keeps_a_change_of_the_running_transaction_when_it_reads_the_member_for_an_update(): void
    {
        $jan = $this->stored();

        $read = $this->entityManager->wrapInTransaction(function () use ($jan): Member {
            $jan->changeContactDetails(null, '1 Station Road');

            return $this->repository->getForUpdate($jan->id());
        });

        $this->assertSame('1 Station Road', $read->address());
    }

    #[Test]
    public function it_reads_several_members_for_an_update_afresh_and_by_id(): void
    {
        $mary = $this->stored();
        $john = $this->stored('john@example.org', 'John B.');
        $this->entityManager
            ->getConnection()
            ->executeStatement('UPDATE member SET address = ? WHERE id IN (?, ?)', ['1 Station Road', $mary->id()->toBinary(), $john->id()->toBinary()])
        ;

        $read = $this->entityManager->wrapInTransaction(fn(): array => $this->repository->getManyForUpdate([$john->id(), Uuid::v7(), $mary->id()]));

        $this->assertSame([$mary, $john], $read);
        $this->assertSame(['1 Station Road', '1 Station Road'], [$mary->address(), $john->address()]);
    }

    #[Test]
    public function it_keeps_a_change_of_the_running_transaction_when_it_reads_several_members_for_an_update(): void
    {
        $mary = $this->stored();

        $this->entityManager->wrapInTransaction(function () use ($mary): void {
            $mary->changeContactDetails(null, '1 Station Road');
            $this->repository->getManyForUpdate([$mary->id()]);
        });

        $this->assertSame('1 Station Road', $mary->address());
    }

    #[Test]
    public function it_reads_no_members_for_an_update_for_no_ids(): void
    {
        $this->assertSame([], $this->repository->getManyForUpdate([]));
    }

    #[Test]
    public function it_stores_the_changes_to_several_members(): void
    {
        $mary = $this->stored();
        $john = $this->stored('john@example.org', 'John B.');
        $mary->allowMcp(true);
        $john->allowMcp(true);

        $this->repository->updateMany([$mary, $john]);

        $stored = $this->entityManager
            ->getConnection()
            ->fetchOne('SELECT COUNT(*) FROM member WHERE mcp_allowed = 1 AND id IN (?, ?)', [$mary->id()->toBinary(), $john->id()->toBinary()])
        ;
        $this->assertEquals(2, $stored);
    }

    private function stored(string $email = 'mary@example.org', string $displayName = 'Mary B.'): Member
    {
        $member = Member::register(new MemberDetails(EmailAddress::fromString($email), 'Mary Baker', $displayName));
        $this->repository->add($member);

        return $member;
    }
}
