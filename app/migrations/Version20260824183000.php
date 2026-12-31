<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

//Дата-миграция: оформление control_items для раздела «Соцсети»
final class Version20260824183000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Update control_items styling for /shop/socialwidget.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "UPDATE `control_items`
            SET
                `background_color` = '#34495e',
                `fontawesome_class` = 'fa-users-viewfinder',
                `img` = NULL
            WHERE `url` = '/<backend>/shop/socialwidget'",
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            "UPDATE `control_items`
            SET
                `background_color` = '',
                `fontawesome_class` = '',
                `img` = 'modules.png'
            WHERE `url` = '/<backend>/shop/socialwidget'",
        );
    }
}
