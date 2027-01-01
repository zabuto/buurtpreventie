<?php

declare(strict_types=1);

namespace App\Tests\Audit\UseCase\VerifyAuditChain;

use App\Audit\UseCase\EraseActorName\EraseActorName;
use App\Audit\UseCase\EraseActorName\EraseActorNameHandler;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChain;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainHandler;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainOutput;
use App\Shared\Domain\Actor;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditKind;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Channel;
use App\Shared\Domain\Role;
use App\Shared\Domain\Transaction;
use App\Shared\Infrastructure\Security\RunAs;
use App\Tests\Database\TestDatabase;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Entries are written through the services of the app and changed with SQL, as someone with access to the database
 * would. Each test starts from an empty log inside the transaction the test bundle rolls back.
 */
#[Group('database')]
final class VerifyAuditChainDatabaseTest extends KernelTestCase
{
    private Connection $connection;

    #[Override]
    protected function setUp(): void
    {
        TestDatabase::require();
        $this->connection = self::service(EntityManagerInterface::class)->getConnection();
        $this->connection->executeStatement('DELETE FROM audit_entry');
        $this->connection->executeStatement('DELETE FROM audit_chain');
    }

    #[Test]
    public function it_reports_entries_written_by_the_app_as_intact(): void
    {
        $this->written(3);

        $output = $this->verify();

        $this->assertSame([true, 3, 3], [$output->intact, $output->actions['intactThrough'], $output->actions['lastPosition']]);
    }

    #[Test]
    public function it_points_at_an_entry_whose_action_was_changed_in_the_database(): void
    {
        $this->written(3);
        $this->connection->executeStatement("UPDATE audit_entry SET action = 'round.deleted' WHERE chain_position = 2");

        $output = $this->verify();

        $this->assertSame([false, 'changed_content', 2], [$output->intact, $output->actions['breakReason'], $output->actions['breakPosition']]);
    }

    /**
     * The channel is a list of values in the code, and the database takes any text.
     */
    #[Test]
    public function it_points_at_an_entry_whose_channel_the_app_does_not_know(): void
    {
        $this->written(3);
        $this->connection->executeStatement("UPDATE audit_entry SET channel = 'fax' WHERE chain_position = 2");

        $output = $this->verify();

        $this->assertSame([false, 'changed_content', 2], [$output->intact, $output->actions['breakReason'], $output->actions['breakPosition']]);
    }

    #[Test]
    public function it_points_at_an_entry_removed_from_the_database(): void
    {
        $this->written(3);
        $this->connection->executeStatement('DELETE FROM audit_entry WHERE chain_position = 2');

        $output = $this->verify();

        $this->assertSame([false, 'missing_entry', 2], [$output->intact, $output->actions['breakReason'], $output->actions['breakPosition']]);
    }

    /**
     * Erasing leaves the chain intact and the display name of the member nowhere in the log.
     */
    #[Test]
    public function it_reports_an_intact_chain_once_a_member_is_erased(): void
    {
        $anna = Uuid::v7();
        $this->record(static fn(AuditTrail $trail) => $trail->record(
            new AuditedAction('member.added', 'member', $anna, ['displayName' => ['old' => null, 'new' => 'Anna Hughes']]),
        ));
        $handler = self::service(EraseActorNameHandler::class);
        self::service(RunAs::class)->member(new Actor(Uuid::v7(), [Role::Admin]), Channel::Console, static fn() => $handler(
            new EraseActorName($anna->toRfc4122()),
        ));

        $output = $this->verify();

        $left = $this->connection->fetchOne("SELECT COUNT(*) FROM audit_entry WHERE changes LIKE '%Anna Hughes%'");
        $this->assertSame(
            [true, 2, 1, 0],
            [
                $output->intact,
                $output->actions['intactThrough'],
                $output->actions['erased'],
                \is_numeric($left) ? (int) $left : $left,
            ],
        );
    }

    #[Test]
    public function it_points_at_the_first_position_when_the_oldest_entries_are_gone(): void
    {
        $this->written(4);
        $this->connection->executeStatement('DELETE FROM audit_entry WHERE chain_position <= 2');

        $output = $this->verify();

        $this->assertSame([false, 'missing_entry', 1], [$output->intact, $output->actions['breakReason'], $output->actions['breakPosition']]);
    }

    #[Test]
    public function it_points_at_the_first_entry_of_a_log_without_hashes(): void
    {
        $this->written(3);
        $this->connection->executeStatement('UPDATE audit_entry SET chain_hash = NULL, changes_hash = NULL');
        $this->connection->executeStatement("UPDATE audit_chain SET chain_hash = UNHEX(REPEAT('00', 32)), chain_position = 3");

        $output = $this->verify();

        $this->assertSame([false, 'inserted_or_relinked', 1], [$output->intact, $output->actions['breakReason'], $output->actions['breakPosition']]);
    }

    #[Test]
    public function it_points_at_an_entry_before_the_first_position(): void
    {
        $this->written(2);
        $this->connection->executeStatement('UPDATE audit_entry SET chain_position = -1, chain_hash = NULL WHERE chain_position = 2');
        $this->connection->executeStatement(<<<'SQL'
            UPDATE audit_chain
            SET chain_position = 1, chain_hash = (SELECT e.chain_hash FROM audit_entry e WHERE e.chain_position = 1)
            WHERE name = 'actions'
            SQL);

        $output = $this->verify();

        $this->assertSame([false, 'inserted_or_relinked', -1], [$output->intact, $output->actions['breakReason'], $output->actions['breakPosition']]);
    }

    #[Test]
    public function it_reports_logins_and_actions_each_from_position_1(): void
    {
        $this->written(2);
        $this->loggedIn(3);

        $output = $this->verify();

        $this->assertSame(
            [true, 2, 3, 0],
            [$output->intact, $output->actions['intactThrough'], $output->logins['intactThrough'], $output->outsideChains],
        );
    }

    #[Test]
    public function it_points_at_a_login_changed_in_the_database_while_the_actions_hold(): void
    {
        $this->written(2);
        $this->loggedIn(3);
        $this->connection->executeStatement("UPDATE audit_entry SET action = 'account.login_failed' WHERE chain = 'logins' AND chain_position = 2");

        $output = $this->verify();

        $this->assertSame(
            [false, true, 'changed_content', 2],
            [$output->intact, $output->actions['intact'], $output->logins['breakReason'], $output->logins['breakPosition']],
        );
    }

    #[Test]
    public function it_points_at_the_first_entry_of_both_chains_when_their_names_are_swapped(): void
    {
        $this->written(2);
        $this->loggedIn(2);
        foreach (['audit_entry' => 'chain', 'audit_chain' => 'name'] as $table => $column) {
            foreach (['actions' => 'swap', 'logins' => 'actions', 'swap' => 'logins'] as $from => $to) {
                $this->connection->update($table, [$column => $to], [$column => $from]);
            }
        }

        $output = $this->verify();

        $this->assertSame(
            [false, 'changed_content', 1, 'changed_content', 1],
            [
                $output->intact,
                $output->actions['breakReason'],
                $output->actions['breakPosition'],
                $output->logins['breakReason'],
                $output->logins['breakPosition'],
            ],
        );
    }

    /**
     * The chain is text in the database, which takes any name; both chains hold without the entry.
     */
    #[Test]
    public function it_fails_on_an_entry_inserted_in_a_chain_the_app_does_not_know(): void
    {
        $this->written(1);
        $this->connection->insert('audit_entry', [
            'id' => Uuid::v7()->toBinary(),
            'occurred_at' => '2026-11-15 12:00:00',
            'action' => 'round.deleted',
            'subject_type' => 'round',
            'subject_id' => Uuid::v7()->toBinary(),
            'channel' => 'web',
            'chain' => 'visits',
            'chain_position' => 1,
        ]);

        $output = $this->verify();

        $this->assertSame(
            [false, true, true, 1],
            [$output->intact, $output->actions['intact'], $output->logins['intact'], $output->outsideChains],
        );
    }

    private function loggedIn(int $count): void
    {
        for ($entry = 0; $entry < $count; ++$entry) {
            $this->record(static fn(AuditTrail $trail) => $trail->record(
                new AuditedAction('account.logged_in', 'member', Uuid::v7(), ['method' => ['old' => null, 'new' => 'code']], AuditKind::Login),
            ));
        }
    }

    private function written(int $count): void
    {
        for ($entry = 0; $entry < $count; ++$entry) {
            $this->record(static fn(AuditTrail $trail) => $trail->record(
                new AuditedAction('round.changed', 'round', Uuid::v7(), ['startsAt' => ['old' => '22:00', 'new' => '23:00']]),
            ));
        }
    }

    /**
     * @param callable(AuditTrail): void $record
     */
    private function record(callable $record): void
    {
        $trail = self::service(AuditTrail::class);
        self::service(RunAs::class)
            ->system(
                Channel::Console,
                static fn() => self::service(Transaction::class)->run(static fn() => $record($trail)),
            )
        ;
    }

    private function verify(): VerifyAuditChainOutput
    {
        self::service(EntityManagerInterface::class)->clear();
        $handler = self::service(VerifyAuditChainHandler::class);

        return self::service(RunAs::class)->system(Channel::Console, static fn(): VerifyAuditChainOutput => $handler(new VerifyAuditChain()));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        \assert($service instanceof $id, \sprintf('The container holds %s.', $id));

        return $service;
    }
}
