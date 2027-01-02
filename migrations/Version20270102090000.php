<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

/**
 * Filtering the audit log on an action reads every entry without this index.
 */
final class Version20270102090000 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Audit: an index for the filter on action';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX audit_entry_action ON audit_entry (action, occurred_at)');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX audit_entry_action ON audit_entry');
    }

    #[Override]
    public function isTransactional(): bool
    {
        return false;
    }
}
