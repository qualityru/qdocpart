<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

// Дата-миграция: переименование route_name в system_access под новые имена маршрутов админки.
final class Version20260903191700 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename system_access route_name: admin_root -> page_admin_root, system_access_edit -> page_admin_system_access_edit.';
    }

    public function up(Schema $schema): void
    {
        // Удаляем admin_root, если для той же группы уже есть page_admin_root.
        $this->addSql(
            "DELETE sa1
            FROM system_access sa1
            INNER JOIN system_access sa2
                ON sa1.group_id = sa2.group_id
                AND sa1.route_name = 'admin_root'
                AND sa2.route_name = 'page_admin_root'"
        );

        $this->addSql(
            "UPDATE system_access
            SET route_name = 'page_admin_root'
            WHERE route_name = 'admin_root'"
        );

        // Удаляем system_access_edit, если для той же группы уже есть page_admin_system_access_edit.
        $this->addSql(
            "DELETE sa1
            FROM system_access sa1
            INNER JOIN system_access sa2
                ON sa1.group_id = sa2.group_id
                AND sa1.route_name = 'system_access_edit'
                AND sa2.route_name = 'page_admin_system_access_edit'"
        );

        $this->addSql(
            "UPDATE system_access
            SET route_name = 'page_admin_system_access_edit'
            WHERE route_name = 'system_access_edit'"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            "UPDATE system_access
            SET route_name = 'admin_root'
            WHERE route_name = 'page_admin_root'"
        );

        $this->addSql(
            "UPDATE system_access
            SET route_name = 'system_access_edit'
            WHERE route_name = 'page_admin_system_access_edit'"
        );
    }
}
