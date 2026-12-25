<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Patrol: when a member last got a mail with the rounds that seek a buddy';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE buddy_mailing (member_id BINARY(16) NOT NULL, last_sent_at DATETIME NOT NULL, PRIMARY KEY (member_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`',
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE buddy_mailing');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
