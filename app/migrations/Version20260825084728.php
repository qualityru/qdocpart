<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Данные перед сменой типа time_last_visit (TEXT → INT): NULL и нечисловые значения → '0'.
 */
final class Version20260825084728 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Normalize users.time_last_visit to numeric string 0 before INT migration.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "UPDATE `users` SET `time_last_visit` = '0'
            WHERE `time_last_visit` IS NULL
               OR TRIM(`time_last_visit`) = ''
               OR `time_last_visit` NOT REGEXP '^[0-9]+$'"
        );
    }

    public function down(Schema $schema): void
    {
        // Не восстанавливаем исходные NULL/пустые значения — безопасный no-op.
    }
}
