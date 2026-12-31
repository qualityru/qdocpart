<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260528120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add content.is_symfony flag and mark admin main page for Symfony (was db_work/dev_sql/symfony_start.sql which no longer used in Symfony project branch).';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->getTable('content')->hasColumn('is_symfony')) {
            $this->addSql(
                "ALTER TABLE `content`
                ADD COLUMN `is_symfony` tinyint(255) NULL DEFAULT 0 COMMENT 'Флаг - материал работает под Symfony' AFTER `order`"
            );
        }

        $this->addSql(
            "UPDATE `content` SET `is_symfony` = 1 WHERE `main_flag` = 1 AND `is_frontend` = 0"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            "UPDATE `content` SET `is_symfony` = 0 WHERE `main_flag` = 1 AND `is_frontend` = 0"
        );

        if ($schema->getTable('content')->hasColumn('is_symfony')) {
            $this->addSql('ALTER TABLE `content` DROP COLUMN `is_symfony`');
        }
    }
}
