<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260630120000 extends AbstractMigration
{
    private const FAR_ICON_SUFFIXES = [
        'fa-address-card',
        'fa-comments',
        'fa-copy',
        'fa-credit-card',
        'fa-envelope',
        'fa-folder',
        'fa-list-alt',
    ];

    public function getDescription(): string
    {
        return 'Strip Font Awesome style prefix from control_items.fontawesome_class (keep part after space).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "UPDATE control_items
            SET fontawesome_class = SUBSTRING_INDEX(fontawesome_class, ' ', -1)
            WHERE fontawesome_class IS NOT NULL
              AND fontawesome_class != ''
              AND fontawesome_class LIKE '% %'"
        );
    }

    public function down(Schema $schema): void
    {
        $farList = implode(', ', array_map(
            static fn (string $suffix): string => "'".$suffix."'",
            self::FAR_ICON_SUFFIXES,
        ));

        $this->addSql(
            "UPDATE control_items
            SET fontawesome_class = CASE
                WHEN fontawesome_class IN ({$farList}) THEN CONCAT('far ', fontawesome_class)
                ELSE CONCAT('fas ', fontawesome_class)
            END
            WHERE fontawesome_class IS NOT NULL
              AND fontawesome_class != ''
              AND fontawesome_class NOT LIKE '% %'"
        );
    }
}
