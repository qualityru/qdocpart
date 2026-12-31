<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

//Дата-миграция: sort_order для stock_zero_price в topbar_items
final class Version20260824181500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Set topbar_items.stock_zero_price sort_order to 15.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'UPDATE `topbar_items` SET `sort_order` = :sortOrder WHERE `code` = :code',
            ['sortOrder' => 15, 'code' => 'stock_zero_price'],
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'UPDATE `topbar_items` SET `sort_order` = :sortOrder WHERE `code` = :code',
            ['sortOrder' => 60, 'code' => 'stock_zero_price'],
        );
    }
}
