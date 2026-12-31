<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * config_items: источник хранения параметра (config.php или ENV) и имя ENV-переменной.
 */
final class Version20260915163000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add config_items.storage and config_items.env_name; migrate update_server to ENV (DOCPART_UPDATE_SERVER).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "ALTER TABLE `config_items`
            ADD COLUMN `storage` varchar(16) NOT NULL DEFAULT 'php'
                COMMENT 'Источник значения: php — config.php, env — .env.local'
                AFTER `default_value`,
            ADD COLUMN `env_name` varchar(255) DEFAULT NULL
                COMMENT 'Имя ENV-переменной при storage=env'
                AFTER `storage`"
        );

        $this->addSql(
            "UPDATE `config_items`
            SET `storage` = 'env', `env_name` = 'DOCPART_UPDATE_SERVER'
            WHERE `name` = 'update_server'"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            "UPDATE `config_items`
            SET `storage` = 'php', `env_name` = NULL
            WHERE `name` = 'update_server'"
        );

        $this->addSql(
            'ALTER TABLE `config_items` DROP COLUMN `env_name`, DROP COLUMN `storage`'
        );
    }
}
