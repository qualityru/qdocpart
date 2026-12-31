<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260723173000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add control_items entry for system access settings page.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "INSERT INTO control_items (items_group, caption, url, `order`, background_color, fontawesome_class)
            SELECT 5, 'Системные разделы', '/<backend>/system_access', 2, '#e74c3c', 'fa-folder-gear'
            WHERE NOT EXISTS (
                SELECT 1 FROM control_items WHERE url = '/<backend>/system_access'
            )"
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            "DELETE FROM control_items WHERE url = '/<backend>/system_access'"
        );
    }
}
