<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Patrol: how a report or comment came in; unknown for those stored before';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE round_report ADD channel VARCHAR(10) DEFAULT NULL');
        $this->addSql('ALTER TABLE round_comment ADD channel VARCHAR(10) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE round_report DROP channel');
        $this->addSql('ALTER TABLE round_comment DROP channel');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
