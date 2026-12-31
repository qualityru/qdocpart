<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260709193000 extends AbstractMigration
{
    /** @var array<string, string> caption => fontawesome_class */
    private const CLASSES_BY_CAPTION = [
        'Содержимое'   => 'fa-books',
        'Пользователи' => 'fa-user-gear',
        'Расширения'   => 'fa-puzzle',
        'Система'      => 'fa-server',
        'Магазин'      => 'fa-cart-shopping-fast',
        'Каталог'      => 'fa-carrot',
    ];

    public function getDescription(): string
    {
        return 'Fill control_groups.fontawesome_class by caption.';
    }

    public function up(Schema $schema): void
    {
        foreach (self::CLASSES_BY_CAPTION as $caption => $class) {
            $this->addSql(
                'UPDATE `control_groups` SET `fontawesome_class` = :class WHERE `caption` = :caption',
                ['class' => $class, 'caption' => $caption],
            );
        }
    }

    public function down(Schema $schema): void
    {
        foreach (array_keys(self::CLASSES_BY_CAPTION) as $caption) {
            $this->addSql(
                'UPDATE `control_groups` SET `fontawesome_class` = NULL WHERE `caption` = :caption',
                ['caption' => $caption],
            );
        }
    }
}
