<?php

declare(strict_types=1);

namespace App\Tests\Audit\Infrastructure\Persistence;

use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChain;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainHandler;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainOutput;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditKind;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Channel;
use App\Shared\Domain\Transaction;
use App\Shared\Infrastructure\Security\RunAs;
use App\Tests\Database\SchemaPreparation;
use App\Tests\Database\TestDatabase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Entries stored before the chain existed get a position by time and id, and the head takes the last of them, so
 * the next entry takes the position after it. Without a hash they do not hold in a check of the chain.
 *
 * The migrations run in processes of their own and commit their DDL, so the test bundle cannot roll back; the test
 * removes its entries and leaves the schema at the latest version.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class AuditChainMigrationTest extends KernelTestCase
{
    private const string BEFORE_THE_CHAIN = 'DoctrineMigrations\Version20261116120000';
    private const string BEFORE_THE_CHAIN_OF_LOGINS = 'DoctrineMigrations\Version20270101120000';

    private EntityManagerInterface $entityManager;
    private Connection $connection;

    /** Without a database setUp skips before it connects, and tearDown has nothing to undo. */
    private bool $connected = false;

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
        $this->connection->executeStatement('DELETE FROM audit_entry');
    }

    #[Override]
    protected function tearDown(): void
    {
        if ($this->connected) {
            $this->assertNull(SchemaPreparation::migrateTo('latest'));
            $this->connection->executeStatement('DELETE FROM audit_entry');
            $this->connection->executeStatement('DELETE FROM audit_chain');
            $this->connection->executeStatement(
                "INSERT INTO audit_chain (name, chain_position, chain_hash) VALUES ('actions', 0, UNHEX(REPEAT('00', 32)))",
            );
        }

        parent::tearDown();
    }

    #[Test]
    public function the_migrations_number_existing_entries_by_time_and_id_and_put_the_head_behind_them(): void
    {
        $this->assertNull(SchemaPreparation::migrateTo(self::BEFORE_THE_CHAIN));
        $laterLowId = Uuid::fromString('0196b0a4-0000-7000-8000-000000000001');
        $laterHighId = Uuid::fromString('0196b0a4-0000-7000-8000-000000000002');
        $earlier = Uuid::fromString('0196b0a4-0000-7000-8000-000000000003');
        $this->storedBeforeTheChain($laterHighId, '2026-11-15 12:00:00');
        $this->storedBeforeTheChain($earlier, '2026-11-14 12:00:00');
        $this->storedBeforeTheChain($laterLowId, '2026-11-15 12:00:00');

        $this->assertNull(SchemaPreparation::migrateTo('latest'));

        $this->assertSame(
            [
                [$earlier->toBinary(), 1, null, null],
                [$laterLowId->toBinary(), 2, null, null],
                [$laterHighId->toBinary(), 3, null, null],
            ],
            $this->connection->fetchAllNumeric('SELECT id, chain_position, changes_hash, chain_hash FROM audit_entry ORDER BY chain_position'),
        );
        $this->assertSame(
            [['actions', 3, \str_repeat("\0", 32)]],
            $this->connection->fetchAllNumeric('SELECT name, chain_position, chain_hash FROM audit_chain ORDER BY name'),
        );
    }

    #[Test]
    public function the_migrations_start_an_empty_log_at_position_zero(): void
    {
        $this->assertNull(SchemaPreparation::migrateTo(self::BEFORE_THE_CHAIN));

        $this->assertNull(SchemaPreparation::migrateTo('latest'));

        $this->assertSame(
            [['actions', 0]],
            $this->connection->fetchAllNumeric('SELECT name, chain_position FROM audit_chain ORDER BY name'),
        );
    }

    /**
     * Down leaves the log with the one chain it had, without the logins that have no place in it; up gives every entry of
     * that chain its place in the chain of actions, hash and all.
     */
    #[Test]
    public function the_migration_to_two_chains_keeps_the_entries_from_before_it_intact(): void
    {
        $this->connection->executeStatement('DELETE FROM audit_chain');
        $this->recorded(new AuditedAction('round.created', 'round', Uuid::v7()));
        $this->recorded(new AuditedAction('account.logged_in', 'member', Uuid::v7(), kind: AuditKind::Login));
        $this->recorded(new AuditedAction('round.changed', 'round', Uuid::v7(), ['startsAt' => ['old' => '22:00', 'new' => '23:00']]));

        $this->assertNull(SchemaPreparation::migrateTo(self::BEFORE_THE_CHAIN_OF_LOGINS));
        $before = [
            $this->connection->fetchAllNumeric('SELECT action, chain_position FROM audit_entry ORDER BY chain_position'),
            $this->connection->fetchAllNumeric('SELECT name, chain_position FROM audit_chain'),
        ];
        $this->assertNull(SchemaPreparation::migrateTo('latest'));

        $verified = $this->verified();
        $this->assertSame([[['round.created', 1], ['round.changed', 2]], [['head', 2]]], $before);
        $this->assertSame([true, 2, 2, 0], [
            $verified->intact,
            $verified->actions['intactThrough'],
            $verified->actions['lastPosition'],
            $verified->logins['lastPosition'],
        ]);
    }

    private function recorded(AuditedAction $action): void
    {
        $trail = self::getContainer()->get(AuditTrail::class);
        $transaction = self::getContainer()->get(Transaction::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(AuditTrail::class, $trail);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(Transaction::class, $transaction);

        $this->runAs()->system(Channel::Console, static fn() => $transaction->run(static fn() => $trail->record($action)));
    }

    private function verified(): VerifyAuditChainOutput
    {
        $handler = self::getContainer()->get(VerifyAuditChainHandler::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(VerifyAuditChainHandler::class, $handler);
        // The migrations changed the heads behind the back of the entity manager.
        $this->entityManager->clear();

        return $this->runAs()->system(Channel::Console, static fn(): VerifyAuditChainOutput => $handler(new VerifyAuditChain()));
    }

    private function runAs(): RunAs
    {
        $runAs = self::getContainer()->get(RunAs::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(RunAs::class, $runAs);

        return $runAs;
    }

    private function storedBeforeTheChain(Uuid $id, string $occurredAt): void
    {
        $this->connection->insert('audit_entry', [
            'id' => $id->toBinary(),
            'changes' => '{"displayName":{"old":null,"new":"Anna H."}}',
            'occurred_at' => $occurredAt,
            'actor_id' => null,
            'actor_name' => null,
            'action' => 'member.added',
            'subject_type' => 'member',
            'subject_id' => Uuid::v7()->toBinary(),
            'channel' => 'console',
        ]);
    }
}
