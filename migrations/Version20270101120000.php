<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Identity: the admin who saw the link of an invitation; unknown for those sent before';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invitation ADD shown_to BINARY(16) DEFAULT NULL, ADD INDEX invitation_shown_to (shown_to)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE invitation DROP INDEX invitation_shown_to, DROP shown_to');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
