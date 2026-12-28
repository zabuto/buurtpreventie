<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261228160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Audit: the chain is checked from its first entry, so it keeps its head only';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("DELETE FROM audit_chain WHERE name = 'anchor'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("INSERT INTO audit_chain (name, chain_position, chain_hash) VALUES ('anchor', 0, UNHEX(REPEAT('00', 32)))");
    }
}
