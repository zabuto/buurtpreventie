<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence;

use App\Patrol\Domain\Catalogue\Outcome;
use App\Patrol\Domain\Catalogue\OutcomeKind;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundReport;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\StaffingRule;
use App\Patrol\Infrastructure\Persistence\DoctrineRoundReportRepository;
use App\Shared\Domain\Channel;
use App\Shared\Domain\NotFound;
use App\Tests\Database\TestDatabase;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Middleware\BacktraceDebugDataHolder;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

#[Group('database')]
final class DoctrineRoundReportRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private DoctrineRoundReportRepository $repository;

    #[Override]
    protected function setUp(): void
    {
        TestDatabase::require();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
        $this->repository = new DoctrineRoundReportRepository($entityManager);
    }

    #[Test]
    public function it_brings_a_report_stored_with_its_round_back_by_id(): void
    {
        $firstWalker = Uuid::v7();
        $outcome = Outcome::create('Opmerkingen ' . Uuid::v7()->toBase58(), OutcomeKind::Remarks);
        $round = Round::plan(
            new RoundStart(new DateTimeImmutable('2026-11-10T21:00:00+00:00')),
            $firstWalker,
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            new DateTimeImmutable('2026-11-01T12:00:00+00:00'),
        );
        $round->signUp(Uuid::v7(), new DateTimeImmutable('2026-11-01T12:00:00+00:00'));
        $report = $round->submitReport($firstWalker, $outcome, 'Poort stond open.', new DateTimeImmutable('2026-11-10T23:00:00+00:00'), Channel::Web);
        $this->entityManager->persist($outcome);
        $this->entityManager->persist($round);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $read = $this->locked($report->id());

        $this->assertSame(
            [$round->id()->toRfc4122(), 'Poort stond open.', Channel::Web],
            [$read->round()->id()->toRfc4122(), $read->note(), $read->channel()],
        );
    }

    /**
     * The migration that added the channel cannot know how an older report came in.
     */
    #[Test]
    public function it_reads_a_report_stored_without_a_channel(): void
    {
        $firstWalker = Uuid::v7();
        $outcome = Outcome::create('Opmerkingen ' . Uuid::v7()->toBase58(), OutcomeKind::Remarks);
        $round = Round::plan(
            new RoundStart(new DateTimeImmutable('2026-11-10T21:00:00+00:00')),
            $firstWalker,
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            new DateTimeImmutable('2026-11-01T12:00:00+00:00'),
        );
        $round->signUp(Uuid::v7(), new DateTimeImmutable('2026-11-01T12:00:00+00:00'));
        $report = $round->submitReport($firstWalker, $outcome, null, new DateTimeImmutable('2026-11-10T23:00:00+00:00'), Channel::Web);
        $this->entityManager->persist($outcome);
        $this->entityManager->persist($round);
        $this->entityManager->flush();
        $this->entityManager->clear();
        $this->entityManager->getConnection()->update('round_report', ['channel' => null], ['id' => $report->id()->toBinary()]);

        $read = $this->locked($report->id());

        $this->assertNull($read->channel());
    }

    /**
     * The outcome of a report loads only when read, and Doctrine then sets its id again, which a readonly id refuses.
     */
    #[Test]
    public function it_loads_the_outcome_of_a_report_when_it_is_read(): void
    {
        $firstWalker = Uuid::v7();
        $name = 'Opmerkingen ' . Uuid::v7()->toBase58();
        $outcome = Outcome::create($name, OutcomeKind::Remarks);
        $round = Round::plan(
            new RoundStart(new DateTimeImmutable('2026-11-10T21:00:00+00:00')),
            $firstWalker,
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            new DateTimeImmutable('2026-11-01T12:00:00+00:00'),
        );
        $round->signUp(Uuid::v7(), new DateTimeImmutable('2026-11-01T12:00:00+00:00'));
        $report = $round->submitReport($firstWalker, $outcome, null, new DateTimeImmutable('2026-11-10T23:00:00+00:00'), Channel::Web);
        $this->entityManager->persist($outcome);
        $this->entityManager->persist($round);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $read = $this->locked($report->id());

        $this->assertSame([$name, OutcomeKind::Remarks], [$read->outcome()->name(), $read->outcome()->kind()]);
    }

    /**
     * The export of a member names the round and the outcome of every report.
     */
    #[Test]
    public function it_reads_the_reports_of_an_author_with_their_round_and_outcome_in_one_query(): void
    {
        $author = Uuid::v7();
        foreach (['2026-11-10T21:00:00+00:00', '2026-11-11T21:00:00+00:00'] as $startsAt) {
            $walker = Uuid::v7();
            $outcome = Outcome::create('Opmerkingen ' . Uuid::v7()->toBase58(), OutcomeKind::Remarks);
            $round = Round::plan(
                new RoundStart(new DateTimeImmutable($startsAt)),
                $walker,
                new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
                new DateTimeImmutable('2026-11-01T12:00:00+00:00'),
            );
            $round->signUp(Uuid::v7(), new DateTimeImmutable('2026-11-01T12:00:00+00:00'));
            $round->submitReport($author, $outcome, null, new DateTimeImmutable('2026-11-12T12:00:00+00:00'), Channel::Web);
            $this->entityManager->persist($outcome);
            $this->entityManager->persist($round);
        }
        $this->entityManager->flush();
        $this->entityManager->clear();
        $queries = self::getContainer()->get('doctrine.debug_data_holder');
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(BacktraceDebugDataHolder::class, $queries);
        $queries->reset();

        $read = \array_map(
            static fn(RoundReport $report): array => [$report->round()->startsAt()->format('Y-m-d'), $report->outcome()->kind()],
            $this->repository->byAuthor($author),
        );

        $this->assertSame(
            [
                ['2026-11-10', OutcomeKind::Remarks],
                ['2026-11-11', OutcomeKind::Remarks],
            ],
            $read,
        );
        $this->assertCount(1, $queries->getData()['default'] ?? []);
    }

    #[Test]
    public function it_reports_an_unknown_report(): void
    {
        $this->expectException(NotFound::class);

        $this->locked(Uuid::v7());
    }

    private function locked(Uuid $id): RoundReport
    {
        return $this->entityManager->wrapInTransaction(fn(): RoundReport => $this->repository->getForUpdate($id));
    }
}
