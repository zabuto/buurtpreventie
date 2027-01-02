<?php

declare(strict_types=1);

namespace App\Tests\Audit\Infrastructure\Persistence\Concurrency;

use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChain;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainHandler;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainOutput;
use App\Identity\Infrastructure\Security\LoginMethod;
use App\Membership\Domain\Member;
use App\Membership\Domain\MemberDetails;
use App\Membership\UseCase\EraseMember\EraseMember;
use App\Patrol\Domain\Catalogue\Outcome;
use App\Patrol\Domain\Catalogue\OutcomeKind;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\StaffingRule;
use App\Patrol\UseCase\CreateRound\CreateRound;
use App\Patrol\UseCase\CreateRound\CreateRoundOutput;
use App\Patrol\UseCase\SignUpForRound\SignUpForRound;
use App\Shared\Domain\Actor;
use App\Shared\Domain\Channel;
use App\Shared\Domain\EmailAddress;
use App\Shared\Domain\Role;
use App\Shared\Domain\Transaction;
use App\Tests\Database\TestDatabase;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundHandlers;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundKernel;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Two writers at once: the head is locked last and before any other lock on the log, so they neither link to one entry
 * nor deadlock. The rows are committed for real, so the test empties the log before and after itself.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentAuditChainTest extends KernelTestCase
{
    private const float LOCK_WAIT_TIMEOUT_SECONDS = 10.0;
    private const string LOCKING_READ = '%FOR UPDATE%';
    private const string NEW_ENTRY = 'INSERT INTO audit_entry%';

    private EntityManagerInterface $entityManager;
    private Connection $connection;
    private RoundHandlers $handlers;

    /** Without a database setUp skips before it connects, and tearDown has nothing to remove. */
    private bool $connected = false;

    /** @var list<Uuid> */
    private array $memberIds = [];

    /** @var list<Uuid> */
    private array $roundIds = [];

    /** @var list<Uuid> */
    private array $outcomeIds = [];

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
        $this->emptyTheLog();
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

        $this->emptyTheLog();
        $rounds = \array_map(static fn(Uuid $id): string => $id->toBinary(), $this->roundIds);
        $members = \array_map(static fn(Uuid $id): string => $id->toBinary(), $this->memberIds);
        $outcomes = \array_map(static fn(Uuid $id): string => $id->toBinary(), $this->outcomeIds);
        $this->connection->executeStatement('DELETE FROM round WHERE id IN (?)', [$rounds], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement('DELETE FROM member WHERE id IN (?)', [$members], [ArrayParameterType::BINARY]);
        $this->connection->executeStatement('DELETE FROM outcome WHERE id IN (?)', [$outcomes], [ArrayParameterType::BINARY]);

        parent::tearDown();
    }

    #[Test]
    public function two_writers_at_once_take_consecutive_positions_in_an_intact_chain(): void
    {
        $owner = $this->walker();
        $first = $this->walker();
        $second = $this->walker();
        $oneRound = $this->round($owner);
        $otherRound = $this->round($owner);

        $this->connection->beginTransaction();
        $this->signUp($oneRound, $first);
        $outcome = $this->whileHoldingTheHead('sign-up', $otherRound, $second);

        $verified = $this->verify();
        $this->assertSame(
            ['done', [1, 2], true, 2],
            [$outcome, $this->positions(), $verified->intact, $verified->actions['intactThrough']],
        );
    }

    /**
     * The second sign-up waits for the round, not the head: the head is taken only as the last step, so the first
     * transaction never holds it while it waits for anything else.
     */
    #[Test]
    public function a_writer_waiting_for_a_round_does_not_deadlock_with_the_one_holding_round_and_head(): void
    {
        $owner = $this->walker();
        $first = $this->walker();
        $second = $this->walker();
        $round = $this->round($owner);

        $this->connection->beginTransaction();
        $this->signUp($round, $first);
        $outcome = $this->whileHoldingTheHead('sign-up', $round, $second);

        $verified = $this->verify();
        $this->assertSame(['done', [1, 2], true], [$outcome, $this->positions(), $verified->intact]);
    }

    /**
     * The writer takes the head and adds its entry between the erasure and its commit. An erasure that holds locks on the
     * entries by then makes that entry wait, and waits for the head itself. Archiving an outcome and a failed login, as
     * an erasure locks every member and these two lock none.
     *
     * @param list<string> $expected the actions in the log, those of the chain of actions first
     */
    #[DataProvider('writersWithoutALockOnAMember')]
    #[Test]
    public function an_erasure_does_not_deadlock_with_a_writer_that_takes_the_head_before_it(string $action, array $expected): void
    {
        $walker = $this->walker();
        $leaver = $this->walker();
        $admin = $this->member(Role::Admin);
        $outcome = $this->outcome();

        [$process, $pipes] = $this->transaction()->run(function () use ($action, $admin, $leaver, $outcome, $walker): array {
            $this->handlers->runAs->member(
                new Actor($admin, [Role::Admin]),
                Channel::Console,
                fn() => ($this->handlers->erase)(new EraseMember($leaver->toRfc4122())),
            );
            $writer = $this->start($action, 'archive-outcome' === $action ? $outcome : $walker, $walker);
            $this->waitsIn(self::NEW_ENTRY, $writer[0]);

            return $writer;
        });
        [$output, $errors] = $this->outcomeOf($process, $pipes);

        $this->assertSame(
            ['done', '', true, $expected],
            [$output, $errors, $this->verify()->intact, $this->connection->fetchFirstColumn('SELECT action FROM audit_entry ORDER BY chain, chain_position')],
        );
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function writersWithoutALockOnAMember(): iterable
    {
        yield 'archiving an outcome' => ['archive-outcome', ['outcome.archived', 'member.erased', 'account.erased', 'audit.actor_name_erased']];
        yield 'a failed login' => ['fail-log-in', ['member.erased', 'account.erased', 'audit.actor_name_erased', 'account.login_failed']];
    }

    /**
     * The login waits for the head of the chain of actions, although it joins the other chain: every writer of the log
     * takes that lock first.
     */
    #[Test]
    public function a_login_next_to_a_planned_round_waits_for_it_and_joins_its_own_chain(): void
    {
        $planner = $this->walker();
        $other = $this->walker();

        $this->connection->beginTransaction();
        $this->plan($planner);
        $outcome = $this->whileHoldingTheHead('log-in', $other, $other);

        $verified = $this->verify();
        $this->assertSame(
            ['done', true, 1, 1],
            [$outcome, $verified->intact, $verified->actions['intactThrough'], $verified->logins['intactThrough']],
        );
    }

    /**
     * The head of the chain of logins exists only once somebody logged in. The second login reads the log as it was
     * before its wait, where that head is missing, unless it reads the head with a lock.
     */
    #[Test]
    public function two_first_logins_at_once_share_one_new_chain(): void
    {
        $first = $this->walker();
        $second = $this->walker();

        $this->connection->beginTransaction();
        $this->handlers->runAs->member(
            new Actor($first, [Role::Walker]),
            Channel::Console,
            fn() => $this->handlers->logins->loggedIn($first, null, LoginMethod::Password),
        );
        $outcome = $this->whileHoldingTheHead('log-in', $second, $second);

        $verified = $this->verify();
        $this->assertSame(
            ['done', true, 2, [['logins', 2]]],
            [
                $outcome,
                $verified->intact,
                $verified->logins['intactThrough'],
                $this->connection->fetchAllNumeric("SELECT name, chain_position FROM audit_chain WHERE name <> 'actions'"),
            ],
        );
    }

    /**
     * A failed login that joins the log after the erasure carries the address of the attempt; it drops it only
     * when it sees the erasure.
     */
    #[Test]
    public function a_failed_login_that_waits_for_an_erasure_names_nothing_of_the_erased_member(): void
    {
        $leaver = $this->walker();
        $admin = $this->member(Role::Admin);

        $this->connection->beginTransaction();
        $this->handlers->runAs->member(
            new Actor($admin, [Role::Admin]),
            Channel::Console,
            fn() => ($this->handlers->erase)(new EraseMember($leaver->toRfc4122())),
        );
        $outcome = $this->whileHoldingTheHead('fail-log-in', $leaver, $leaver);

        $this->assertSame(
            ['done', true, [['account.login_failed', null]]],
            [
                $outcome,
                $this->verify()->intact,
                $this->connection->fetchAllNumeric("SELECT action, changes FROM audit_entry WHERE chain = 'logins'"),
            ],
        );
    }

    private function plan(Uuid $walker): void
    {
        $planned = $this->handlers->runAs->member(
            new Actor($walker, [Role::Walker]),
            Channel::Console,
            fn(): CreateRoundOutput => ($this->handlers->create)(new CreateRound(new DateTimeImmutable('+1 day')->format(\DATE_ATOM))),
        );
        $this->roundIds[] = Uuid::fromString($planned->id);
    }

    private function signUp(Uuid $round, Uuid $walker): void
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
    private function whileHoldingTheHead(string $action, Uuid $subject, Uuid $actor): string
    {
        [$process, $pipes] = $this->start($action, $subject, $actor);

        $waited = $this->waitsIn(self::LOCKING_READ, $process);
        $this->connection->commit();

        [$output, $errors] = $this->outcomeOf($process, $pipes);
        $this->assertSame(
            [true, ''],
            [$waited, $errors],
            \sprintf('The racing %s, which reported "%s", never waited for a lock.', $action, $output),
        );

        return $output;
    }

    /**
     * @return array{resource, array<int, resource>} the process and its pipes
     */
    private function start(string $action, Uuid $subject, Uuid $actor): array
    {
        $process = \proc_open(
            [
                \PHP_BINARY,
                __DIR__ . '/../../../../Patrol/Infrastructure/Persistence/Concurrency/round-action.php',
                $action,
                $subject->toRfc4122(),
                $actor->toRfc4122(),
            ],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            [...\getenv(), 'APP_ENV' => 'test'],
        );
        $this->assertIsResource($process);

        return [$process, $pipes];
    }

    /**
     * @param resource $process
     * @param array<int, resource> $pipes
     *
     * @return array{string, string} what the process reported and its errors, once it has ended
     */
    private function outcomeOf($process, array $pipes): array
    {
        [1 => $stdout, 2 => $stderr] = $pipes;
        $output = \trim((string) \stream_get_contents($stdout));
        $errors = \trim((string) \stream_get_contents($stderr));
        \proc_close($process);

        return [$output, $errors];
    }

    /**
     * A statement of another session that locks and stays in the process list waits for a lock; see RoundRaceTestCase
     * for why the process list rather than the InnoDB lock tables.
     *
     * @param resource $process
     *
     * @return bool false once the process ends without waiting
     */
    private function waitsIn(string $statement, $process): bool
    {
        $deadline = \microtime(true) + self::LOCK_WAIT_TIMEOUT_SECONDS;
        while (\microtime(true) < $deadline && \proc_get_status($process)['running']) {
            $waiting = $this->connection->fetchOne(
                'SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE DB = DATABASE() AND ID <> CONNECTION_ID() AND INFO LIKE ?',
                [$statement],
            );
            \assert(\is_numeric($waiting), 'COUNT(*) gives a number.');
            if (0 < (int) $waiting) {
                return true;
            }

            \usleep(20_000);
        }

        return false;
    }

    private function verify(): VerifyAuditChainOutput
    {
        $handler = self::getContainer()->get(VerifyAuditChainHandler::class);
        // @phpstan-ignore function.alreadyNarrowedType, instanceof.alwaysTrue (PHPStan reads the type from the container, Mago does not)
        \assert($handler instanceof VerifyAuditChainHandler, 'The console keeps the handler in the container.');
        $this->entityManager->clear();

        return $this->handlers->runAs->system(Channel::Console, static fn(): VerifyAuditChainOutput => $handler(new VerifyAuditChain()));
    }

    /**
     * @return list<int>
     */
    private function positions(): array
    {
        return \array_map(
            static fn(mixed $position): int => \is_numeric($position) ? (int) $position : -1,
            $this->connection->fetchFirstColumn('SELECT chain_position FROM audit_entry ORDER BY chain_position'),
        );
    }

    private function emptyTheLog(): void
    {
        $this->connection->executeStatement('DELETE FROM audit_entry');
        $this->connection->executeStatement('DELETE FROM audit_chain');
        $this->connection->executeStatement(
            "INSERT INTO audit_chain (name, chain_position, chain_hash) VALUES ('actions', 0, UNHEX(REPEAT('00', 32)))",
        );
    }

    private function transaction(): Transaction
    {
        $transaction = self::getContainer()->get(Transaction::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(Transaction::class, $transaction);

        return $transaction;
    }

    private function walker(): Uuid
    {
        return $this->member(Role::Walker);
    }

    private function member(Role $role): Uuid
    {
        $suffix = Uuid::v7()->toBase58();
        $member = Member::register(new MemberDetails(EmailAddress::fromString($suffix . '@example.org'), 'Walker ' . $suffix, 'Walker ' . $suffix));
        $member->changeRoles([$role]);
        $this->entityManager->persist($member);
        $this->entityManager->flush();
        $this->memberIds[] = $member->id();

        return $member->id();
    }

    private function round(Uuid $owner): Uuid
    {
        $round = Round::plan(
            new RoundStart(new DateTimeImmutable('+1 day')),
            $owner,
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 7),
            new DateTimeImmutable(),
        );
        $this->entityManager->persist($round);
        $this->entityManager->flush();
        $this->entityManager->clear();
        $this->roundIds[] = $round->id();

        return $round->id();
    }

    private function outcome(): Uuid
    {
        $outcome = Outcome::create('Rustig ' . Uuid::v7()->toBase58(), OutcomeKind::NothingToReport);
        $this->entityManager->persist($outcome);
        $this->entityManager->flush();
        $this->outcomeIds[] = $outcome->id();

        return $outcome->id();
    }
}
