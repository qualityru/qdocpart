<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260528173000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Grant admin_root_resourse access to groups with for_backend = 1.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "INSERT INTO system_access (route_name, group_id)
            SELECT 'admin_root_resourse', g.id
            FROM `groups` g
            LEFT JOIN system_access sa
                ON sa.route_name = 'admin_root_resourse'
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
            WHERE sa.route_name = 'admin_root_resourse'
              AND g.for_backend = 1"
        );
    }
}
