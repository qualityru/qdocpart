<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;


final class Version20260630150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Update fontawesome_class for selected control_items by url (url not modified).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE control_items SET fontawesome_class = 'fa-list-tree' WHERE `url` = '/<backend>/content/content_tree'");
        $this->addSql("UPDATE control_items SET fontawesome_class = 'fa-folder-tree' WHERE `url` = '/<backend>/shop/catalogue/catalogue_editor'");
        $this->addSql("UPDATE control_items SET fontawesome_class = 'fa-ban-bug' WHERE `url` = '/<backend>/system/debug'");
        $this->addSql("UPDATE control_items SET fontawesome_class = 'fa-bags-shopping' WHERE `url` = '/<backend>/marketplaces'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE control_items SET fontawesome_class = 'fa-paste' WHERE `url` = '/<backend>/content/content_tree'");
        $this->addSql("UPDATE control_items SET fontawesome_class = 'fa-folder' WHERE `url` = '/<backend>/shop/catalogue/catalogue_editor'");
        $this->addSql("UPDATE control_items SET fontawesome_class = 'fa-exclamation-triangle' WHERE `url` = '/<backend>/system/debug'");
        $this->addSql("UPDATE control_items SET fontawesome_class = 'fa-globe' WHERE `url` = '/<backend>/marketplaces'");
    }
}
