<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence\Concurrency;

use App\Identity\Domain\Account;
use App\Identity\Domain\ApiToken;
use App\Identity\Domain\Invitation;
use App\Identity\Domain\LoginChallenge;
use App\Identity\Domain\LoginCodeHasher;
use App\Identity\Domain\TokenScope;
use App\Identity\Domain\TokenTerms;
use App\Membership\Domain\Member;
use App\Membership\Domain\MemberDetails;
use App\Patrol\Domain\Catalogue\MeetingPoint;
use App\Patrol\Domain\Catalogue\Outcome;
use App\Patrol\Domain\Catalogue\OutcomeKind;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\StaffingRule;
use App\Patrol\UseCase\SignUpForRound\SignUpForRound;
use App\Settings\Domain\SettingName;
use App\Shared\Domain\Actor;
use App\Shared\Domain\Channel;
use App\Shared\Domain\EmailAddress;
use App\Shared\Domain\Role;
use App\Tests\Database\TestDatabase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Two changes to the same data at the same moment: a round, a member, a login, the settings or a brand image. One PHP process cannot wait on two connections, so a test runs the
 * first action through the real handler inside a transaction it keeps open, starts the second action in a process of
 * its own, waits until that process waits for a lock, and only then commits.
 *
 * In that order the second action reads the row after the first one committed only when it locks that row. The
 * rows are committed for real, so the test case removes them itself.
 */
#[Group('database')]
#[SkipDatabaseRollback]
abstract class RoundRaceTestCase extends KernelTestCase
{
    private const float LOCK_WAIT_TIMEOUT_SECONDS = 10.0;

    private EntityManagerInterface $entityManager;
    protected Connection $connection;
    protected RoundHandlers $handlers;

    /** Without a database setUp skips before it connects, and tearDown has nothing to remove. */
    private bool $connected = false;

    /** @var list<Uuid> */
    private array $memberIds = [];

    /** @var list<Uuid> */
    private array $roundIds = [];

    /** @var list<Uuid> */
    private array $outcomeIds = [];

    /** @var list<Uuid> */
    private array $meetingPointIds = [];

    #[Override]
    protected function setUp(): void
    {
        TestDatabase::require();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
        $this->connection = $entityManager->getConnection();
        $this->connected = true;
        $this->handlers = RoundKernel::handlers();
    }

    #[Override]
    protected function tearDown(): void
    {
        if (!$this->connected) {
            parent::tearDown();

            return;
        }
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        $meetingPoints = \array_map(static fn(Uuid $id): string => $id->toBinary(), $this->meetingPointIds);
        $roundsAtMeetingPoints = $this->connection->fetchFirstColumn(
            'SELECT id FROM round WHERE meeting_point_id IN (?)',
            [$meetingPoints],
            [ArrayParameterType::BINARY],
        );
        $rounds = [...\array_map(static fn(Uuid $id): string => $id->toBinary(), $this->roundIds), ...$roundsAtMeetingPoints];
        $members = \array_map(static fn(Uuid $id): string => $id->toBinary(), $this->memberIds);
        $outcomes = \array_map(static fn(Uuid $id): string => $id->toBinary(), $this->outcomeIds);
        $tokens = $this->connection->fetchFirstColumn('SELECT id FROM api_token WHERE member_id IN (?)', [$members], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement(
            'DELETE FROM audit_entry WHERE subject_id IN (?)',
            [[...$rounds, ...$members, ...$meetingPoints, ...$outcomes, ...$tokens, Uuid::fromString(SettingName::SUBJECT_ID)->toBinary()]],
            [ArrayParameterType::BINARY],
        );
        $this->connection->executeStatement('DELETE FROM round WHERE id IN (?)', [$rounds], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement('DELETE FROM meeting_point WHERE id IN (?)', [$meetingPoints], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement('DELETE FROM buddy_mail_day');
        $this->connection->executeStatement('DELETE FROM login_challenge WHERE member_id IN (?)', [$members], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement('DELETE FROM invitation WHERE member_id IN (?)', [$members], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement('DELETE FROM api_token WHERE member_id IN (?)', [$members], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement('DELETE FROM account WHERE member_id IN (?)', [$members], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement('DELETE FROM member WHERE id IN (?)', [$members], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement('DELETE FROM outcome WHERE id IN (?)', [$outcomes], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement("DELETE FROM setting WHERE name IN ('patrol.minimum_walkers', 'patrol.maximum_walkers', 'brand.logo')");

        parent::tearDown();
    }

    final protected function asWalker(Uuid $walker, callable $action): void
    {
        $this->handlers->runAs->member(new Actor($walker, [Role::Walker]), Channel::Console, $action);
    }

    final protected function asAdmin(Uuid $admin, callable $action): void
    {
        $this->handlers->runAs->member(new Actor($admin, [Role::Admin]), Channel::Console, $action);
    }

    final protected function asCoordinator(Uuid $coordinator, callable $action): void
    {
        $this->handlers->runAs->member(new Actor($coordinator, [Role::Coordinator]), Channel::Console, $action);
    }

    final protected function cancelledCount(Uuid $round): int
    {
        return $this->numberOf('SELECT COUNT(*) FROM round WHERE id = ? AND cancelled_at IS NOT NULL', $round);
    }

    final protected function signUp(Uuid $round, Uuid $walker): void
    {
        $this->handlers->runAs->member(
            new Actor($walker, [Role::Walker]),
            Channel::Console,
            fn() => ($this->handlers->signUp)(new SignUpForRound($round->toRfc4122())),
        );
    }

    /**
     * Starts the racing action, commits the open transaction once that action waits for a lock, and returns what the
     * racing process reports.
     */
    final protected function whileHoldingTheLock(
        string $action,
        Uuid $subject,
        Uuid $actor,
        ?Uuid $outcomeOrMember = null,
        ?callable $beforeCommit = null,
    ): string {
        $process = \proc_open(
            [\PHP_BINARY, __DIR__ . '/round-action.php', $action, $subject->toRfc4122(), $actor->toRfc4122(), $outcomeOrMember?->toRfc4122() ?? ''],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            [...\getenv(), 'APP_ENV' => 'test'],
        );
        $this->assertIsResource($process);

        $waited = $this->aTransactionWaitsForALock();
        if (null !== $beforeCommit) {
            $beforeCommit();
        }
        $this->connection->commit();

        [1 => $stdout, 2 => $stderr] = $pipes;
        $this->assertIsResource($stdout);
        $this->assertIsResource($stderr);
        $output = \trim((string) \stream_get_contents($stdout));
        $errors = \trim((string) \stream_get_contents($stderr));
        \proc_close($process);
        $this->assertSame(
            [true, ''],
            [$waited, $errors],
            \sprintf('The racing %s, which reported "%s", never waited for a lock.', $action, $output),
        );

        return $output;
    }

    /**
     * The process list shows a user's own sessions without the PROCESS privilege that the InnoDB lock tables need. Only
     * the test database of this run counts, as another run on the same server waits for locks too. A locking statement
     * that two looks in a row find waits for its lock; without a wait it ends long before the next look.
     */
    private function aTransactionWaitsForALock(): bool
    {
        $deadline = \microtime(true) + self::LOCK_WAIT_TIMEOUT_SECONDS;
        $seenBefore = [];
        while (\microtime(true) < $deadline) {
            /** @var list<string> $locking */
            $locking = $this->connection->fetchFirstColumn(
                "SELECT INFO FROM information_schema.PROCESSLIST WHERE DB = DATABASE() AND ID <> CONNECTION_ID() AND (INFO LIKE '%FOR UPDATE%' OR INFO LIKE '%ON DUPLICATE KEY UPDATE%')",
            );
            if ([] !== \array_intersect($locking, $seenBefore)) {
                return true;
            }

            $seenBefore = $locking;
            \usleep(20_000);
        }

        return false;
    }

    /**
     * Forgets what the entity manager loaded, as a request of its own would start.
     */
    final protected function startAfresh(): void
    {
        $this->entityManager->clear();
    }

    final protected function walkerCount(Uuid $round): int
    {
        return $this->numberOf('SELECT COUNT(*) FROM participation WHERE round_id = ?', $round);
    }

    final protected function numberOf(string $query, Uuid ...$parameters): int
    {
        $count = $this->connection->fetchOne($query, \array_values(\array_map(static fn(Uuid $id): string => $id->toBinary(), $parameters)));
        $this->assertIsNumeric($count);

        return (int) $count;
    }

    final protected function walker(): Uuid
    {
        return $this->member(Role::Walker);
    }

    final protected function member(Role $role): Uuid
    {
        $suffix = Uuid::v7()->toBase58();
        $member = Member::register(new MemberDetails(EmailAddress::fromString($suffix . '@example.org'), 'Loper ' . $suffix, 'Loper ' . $suffix));
        $member->changeRoles([$role]);
        $this->entityManager->persist($member);
        $this->entityManager->flush();
        $this->memberIds[] = $member->id();

        return $member->id();
    }

    final protected function storePasswordHash(Uuid $member, string $hash): void
    {
        $account = Account::open($member);
        $account->renewPasswordHash($hash);
        $this->entityManager->persist($account);
        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    /**
     * An open login code of the member, the one the racing process types.
     */
    final protected function storeLoginCode(Uuid $member): void
    {
        $id = RoundKernel::challengeId($member);
        $hasher = self::getContainer()->get(LoginCodeHasher::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(LoginCodeHasher::class, $hasher);
        $this->store(LoginChallenge::open($id, $member, $hasher->hash($id, RoundKernel::LOGIN_CODE), new DateTimeImmutable()));
    }

    /**
     * An open invitation of the member, the one the racing process presents.
     */
    final protected function storeInvitation(Uuid $member): void
    {
        $this->store(Invitation::issue($member, RoundKernel::invitationSecret($member), new DateTimeImmutable()));
    }

    final protected function storeToken(Uuid $member): Uuid
    {
        $token = ApiToken::issue(
            $member,
            new TokenTerms('Script', [TokenScope::Read], new DateTimeImmutable('+30 days')),
            'bpt_' . \bin2hex(\random_bytes(32)),
            new DateTimeImmutable(),
        );
        $this->store($token);

        return $token->id();
    }

    private function store(object $entity): void
    {
        $this->entityManager->persist($entity);
        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    final protected function round(Uuid $owner, int $maximumWalkers, string $startsAt = '+1 day', string $createdAt = 'now'): Uuid
    {
        $round = Round::plan(
            new RoundStart(new DateTimeImmutable($startsAt)),
            $owner,
            new StaffingRule(minimumWalkers: 2, maximumWalkers: $maximumWalkers),
            new DateTimeImmutable($createdAt),
        );
        $this->entityManager->persist($round);
        $this->entityManager->flush();
        $this->entityManager->clear();
        $this->roundIds[] = $round->id();

        return $round->id();
    }

    /**
     * A round of the walker and a buddy that started an hour ago, which is walked until it is cancelled.
     */
    final protected function walkedRound(Uuid $walker): Uuid
    {
        $round = Round::plan(
            new RoundStart(new DateTimeImmutable('-1 hour')),
            $walker,
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 2),
            new DateTimeImmutable('-1 day'),
        );
        $round->signUp($this->walker(), new DateTimeImmutable('-1 day'));
        $this->entityManager->persist($round);
        $this->entityManager->flush();
        $this->entityManager->clear();
        $this->roundIds[] = $round->id();

        return $round->id();
    }

    final protected function meetingPoint(): Uuid
    {
        $meetingPoint = MeetingPoint::create('Playground ' . Uuid::v7()->toBase58());
        $this->entityManager->persist($meetingPoint);
        $this->entityManager->flush();
        $this->entityManager->clear();
        $this->meetingPointIds[] = $meetingPoint->id();

        return $meetingPoint->id();
    }

    final protected function outcome(): Uuid
    {
        $outcome = Outcome::create('Rustig ' . Uuid::v7()->toBase58(), OutcomeKind::NothingToReport);
        $this->entityManager->persist($outcome);
        $this->entityManager->flush();
        $this->outcomeIds[] = $outcome->id();

        return $outcome->id();
    }
}
