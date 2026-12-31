<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260910160013 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE users CHANGE time_registered time_registered INT DEFAULT 0 NOT NULL COMMENT \'Unix timestamp (UTC): время регистрации\', CHANGE time_last_visit time_last_visit INT DEFAULT 0 NOT NULL COMMENT \'Unix timestamp (UTC): время последнего визита\'');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE users CHANGE time_registered time_registered TEXT DEFAULT NULL COMMENT \'Время создания этой записи\', CHANGE time_last_visit time_last_visit INT DEFAULT 0 NOT NULL COMMENT \'Время последнего визита\'');
    }
}
