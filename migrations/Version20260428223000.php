<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260428223000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create tutor_memory table for PolyglotteAI learning memory';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE tutor_memory (id INT AUTO_INCREMENT NOT NULL, user_id VARCHAR(190) NOT NULL, level VARCHAR(10) NOT NULL, errors JSON NOT NULL, history JSON NOT NULL, updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX uniq_tutor_memory_user_id (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE tutor_memory');
    }
}

