<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Membership: the language of a member; none for those stored before';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE member ADD language VARCHAR(2) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE member DROP language');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
