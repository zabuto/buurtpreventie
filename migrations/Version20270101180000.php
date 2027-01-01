<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

/**
 * Stored entries keep their place and their hash: the chain `actions` starts where the one chain of the log started.
 */
final class Version20270101180000 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Audit: a chain of its own for entries about logging in';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE audit_entry
            ADD chain VARCHAR(10) DEFAULT 'actions' NOT NULL,
            DROP INDEX audit_entry_chain_position,
            ADD UNIQUE INDEX audit_entry_chain_position (chain, chain_position)
            SQL);
        $this->addSql("UPDATE audit_chain SET name = 'actions' WHERE name = 'head'");
    }

    /**
     * Both chains count from position 1, so the entries about logging in have no place in a log with one chain.
     */
    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM audit_entry WHERE chain <> 'actions'");
        $this->addSql("DELETE FROM audit_chain WHERE name <> 'actions'");
        $this->addSql("UPDATE audit_chain SET name = 'head' WHERE name = 'actions'");
        $this->addSql(<<<'SQL'
            ALTER TABLE audit_entry
            DROP INDEX audit_entry_chain_position,
            DROP chain,
            ADD UNIQUE INDEX audit_entry_chain_position (chain_position)
            SQL);
    }

    #[Override]
    public function isTransactional(): bool
    {
        return false;
    }
}
