<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260630140000 extends AbstractMigration
{
    private const URLS = [
        '/<backend>/content/content_tree',
        '/<backend>/shop/catalogue/catalogue_editor',
        '/<backend>/shop/filter',
        '/<backend>/system/debug',
        '/<backend>/marketplaces',
    ];

    public function getDescription(): string
    {
        return 'Set background_color for selected control_items by url.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "UPDATE control_items
            SET background_color = CASE url
                WHEN '/<backend>/content/content_tree' THEN '#34495e'
                WHEN '/<backend>/shop/catalogue/catalogue_editor' THEN '#34495e'
                WHEN '/<backend>/shop/filter' THEN '#3498db'
                WHEN '/<backend>/system/debug' THEN '#34495e'
                WHEN '/<backend>/marketplaces' THEN '#ff4b39'
            END
            WHERE url IN (
                '/<backend>/content/content_tree',
                '/<backend>/shop/catalogue/catalogue_editor',
                '/<backend>/shop/filter',
                '/<backend>/system/debug',
                '/<backend>/marketplaces'
            )"
        );
    }

    public function down(Schema $schema): void
    {
        $urlList = implode(', ', array_map(
            static fn (string $url): string => "'".$url."'",
            self::URLS,
        ));

        $this->addSql(
            "UPDATE control_items
            SET background_color = ''
            WHERE url IN ({$urlList})"
        );
    }
}
