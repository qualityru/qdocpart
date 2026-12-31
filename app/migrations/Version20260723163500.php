<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260723163500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Grant admin_root and system_access_edit access to groups with for_backend = 1.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "INSERT INTO system_access (route_name, group_id)
            SELECT 'admin_root', g.id
            FROM `groups` g
            LEFT JOIN system_access sa
                ON sa.route_name = 'admin_root'
                AND sa.group_id = g.id
            WHERE g.for_backend = 1
              AND sa.id IS NULL"
        );

        $this->addSql(
            "INSERT INTO system_access (route_name, group_id)
            SELECT 'system_access_edit', g.id
            FROM `groups` g
            LEFT JOIN system_access sa
                ON sa.route_name = 'system_access_edit'
                AND sa.group_id = g.id
            WHERE g.for_backend = 1
              AND sa.id IS NULL"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            "DELETE sa
            FROM system_access sa
            INNER JOIN `groups` g ON g.id = sa.group_id
            WHERE sa.route_name IN ('admin_root', 'system_access_edit')
              AND g.for_backend = 1"
        );
    }
}
