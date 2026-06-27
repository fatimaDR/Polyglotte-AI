<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260611164000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove obsolete Doctrine type comment from tutor_memory.updated_at';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tutor_memory CHANGE updated_at updated_at DATETIME NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tutor_memory CHANGE updated_at updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
    }
}
