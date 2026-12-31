<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * config_items: перенос настроек почты (E-mail) в ENV (.env.local), префикс DOCPART_MAIL_*.
 */
final class Version20260915180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Migrate mail config_items (from_name, smtp_*) to ENV with DOCPART_MAIL_* env_name.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_FROM_NAME' WHERE `name` = 'from_name'"
        );
        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_FROM_EMAIL' WHERE `name` = 'from_email'"
        );
        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_MODE' WHERE `name` = 'smtp_mode'"
        );
        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_ENCRYPTION' WHERE `name` = 'smtp_encryption'"
        );
        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_HOST' WHERE `name` = 'smtp_host'"
        );
        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_PORT' WHERE `name` = 'smtp_port'"
        );
        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_USERNAME' WHERE `name` = 'smtp_username'"
        );
        $this->addSql(
            "UPDATE `config_items` SET `storage` = 'env', `env_name` = 'DOCPART_MAIL_SMTP_PASSWORD' WHERE `name` = 'smtp_password'"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            "UPDATE `config_items`
            SET `storage` = 'php', `env_name` = NULL
            WHERE `name` IN (
                'from_name', 'from_email', 'smtp_mode', 'smtp_encryption',
                'smtp_host', 'smtp_port', 'smtp_username', 'smtp_password'
            )"
        );
    }
}
