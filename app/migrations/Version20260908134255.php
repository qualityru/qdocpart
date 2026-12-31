<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260908134255 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_keys (user_id INT NOT NULL COMMENT \'Владелец ключа (users.user_id)\', key_hash VARCHAR(64) NOT NULL COMMENT \'SHA-256 (hex) полного API-ключа\', key_prefix VARCHAR(16) NOT NULL COMMENT \'Префикс ключа для отображения в UI\', ip VARCHAR(64) DEFAULT NULL COMMENT \'NULL — любой IP; иначе IP или CIDR\', active TINYINT DEFAULT 1 NOT NULL COMMENT \'Ключ активен\', created_at INT NOT NULL COMMENT \'Unix timestamp (UTC) времени создания\', id INT AUTO_INCREMENT NOT NULL, INDEX IDX_api_keys_user_id (user_id), INDEX IDX_api_keys_key_prefix (key_prefix), UNIQUE INDEX UNIQ_api_keys_key_hash (key_hash), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE api_keys');
    }
}
