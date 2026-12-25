<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261225150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Patrol: the days the mail on open rounds had its turn, instead of the last mail per member';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE buddy_mail_day (local_day DATE NOT NULL, PRIMARY KEY (local_day)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('DROP TABLE buddy_mailing');
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE buddy_mailing (member_id BINARY(16) NOT NULL, last_sent_at DATETIME NOT NULL, PRIMARY KEY (member_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`',
        );
        $this->addSql('DROP TABLE buddy_mail_day');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
