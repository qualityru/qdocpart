<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

//Дата-миграция: удаление кнопки SSL из каталога topbar_items
final class Version20260824180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove ssl item from topbar_items catalog.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("DELETE FROM `topbar_items` WHERE `code` = 'ssl'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'INSERT INTO `topbar_items` (
                `code`, `sort_order`, `icon_class`, `icon_style`, `icon_color`,
                `has_link`, `link_type`, `link_ref`, `link_target`,
                `has_text`, `text_key`, `title_key`,
                `background_enabled`, `has_counter`, `show_when_counter_zero`, `has_warning_sign`,
                `state_source`, `show_anyway`, `visible_from`, `debug_show`, `enabled`
            ) SELECT
                :code, :sort, :icon, :iconStyle, :iconColor,
                :hasLink, :linkType, :linkRef, :linkTarget,
                :hasText, :textKey, :titleKey,
                :bgEnabled, :hasCounter, :showZero, :hasWarn,
                :stateSource, :showAnyway, :visibleFrom, :debugShow, 1
            WHERE NOT EXISTS (
                SELECT 1 FROM `topbar_items` WHERE `code` = \'ssl\'
            )',
            [
                'code' => 'ssl',
                'sort' => 10,
                'icon' => 'fa-lock',
                'iconStyle' => 'fa-thin',
                'iconColor' => null,
                'hasLink' => 0,
                'linkType' => 'none',
                'linkRef' => null,
                'linkTarget' => '',
                'hasText' => 1,
                'textKey' => null,
                'titleKey' => 'topbar.ssl.title',
                'bgEnabled' => 1,
                'hasCounter' => 0,
                'showZero' => 1,
                'hasWarn' => 1,
                'stateSource' => 'ssl',
                'showAnyway' => 0,
                'visibleFrom' => 'xl',
                'debugShow' => 0,
            ],
        );
    }
}
