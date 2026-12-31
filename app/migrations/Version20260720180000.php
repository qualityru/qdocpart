<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260720180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create topbar_items catalog and seed legacy desktop.php items.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            "CREATE TABLE `topbar_items` (
                `id` INT AUTO_INCREMENT NOT NULL,
                `code` VARCHAR(64) NOT NULL COMMENT 'Стабильный ключ (snapshot, i18n, WS)',
                `sort_order` INT NOT NULL DEFAULT 0 COMMENT 'Порядок в топбаре',
                `enabled` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Включён',
                `icon_class` VARCHAR(128) NOT NULL DEFAULT '' COMMENT 'Основной класс FA (fa-shopbag, fa-square)',
                `icon_style` VARCHAR(32) NOT NULL DEFAULT 'fa-thin' COMMENT 'Стилевой префикс FA',
                `icon_color` VARCHAR(16) DEFAULT NULL COMMENT 'CSS-цвет иконки (#ff5722 для квадрата)',
                `has_link` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Есть ссылка',
                `link_type` VARCHAR(32) NOT NULL DEFAULT 'none' COMMENT 'none|url|route',
                `link_ref` VARCHAR(512) DEFAULT NULL COMMENT 'URL или имя route',
                `link_target` VARCHAR(32) NOT NULL DEFAULT '' COMMENT 'target атрибута ссылки',
                `has_text` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Показывать текст рядом с иконкой',
                `text_key` VARCHAR(128) DEFAULT NULL COMMENT 'Ключ i18n текста (если не из state)',
                `title_key` VARCHAR(128) DEFAULT NULL COMMENT 'Ключ i18n title подсказки',
                `background_enabled` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Может менять фон по состоянию',
                `has_counter` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Badge со счётчиком',
                `show_when_counter_zero` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Показывать элемент при count=0',
                `has_warning_sign` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Доп. знак info/attention',
                `state_source` VARCHAR(32) NOT NULL DEFAULT 'none' COMMENT 'none|ssl|comms|counter|stock',
                `show_anyway` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Показывать без проверки доступа',
                `visible_from` VARCHAR(8) NOT NULL DEFAULT 'xl' COMMENT 'always|sm|md|lg|xl|xxl — мин. Bootstrap-breakpoint',
                `debug_show` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 — принудительно показывать кнопку для отладки вёрстки',
                UNIQUE INDEX UNIQ_topbar_items_code (`code`),
                INDEX IDX_topbar_items_sort (`sort_order`),
                PRIMARY KEY(`id`)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB",
        );

        $rows = [
            ['ssl', 10, 'fa-lock', 'fa-thin', null, 0, 'none', null, '', 1, null, 'topbar.ssl.title', 1, 0, 1, 1, 'ssl', 0, 'xl', 0],
            ['comms_email', 20, 'fa-envelope', 'fa-thin', null, 1, 'url', '/<backend>/control/communications', '', 1, null, 'topbar.comms.link_title', 1, 0, 1, 1, 'comms', 0, 'xl', 0],
            ['comms_sms', 30, 'fa-phone', 'fa-thin', null, 1, 'url', '/<backend>/control/communications', '', 1, null, 'topbar.comms.link_title', 1, 0, 1, 1, 'comms', 0, 'xl', 0],
            ['stock_limited', 40, 'fa-exclamation', 'fa-solid', '#ff3a3a', 1, 'url', '/<backend>/shop/logistics/stock?limited=1', '', 0, null, 'topbar.stock.limited.title', 0, 1, 0, 0, 'stock', 0, 'always', 0],
            ['stock_bad', 50, 'fa-square', 'fa-solid', '#ff5722', 1, 'url', '/<backend>/shop/logistics/stock', '', 0, null, 'topbar.stock.bad.title', 0, 0, 0, 0, 'stock', 0, 'always', 0],
            ['stock_zero_price', 60, 'fa-square', 'fa-solid', '#ffe500', 1, 'url', '/<backend>/shop/logistics/stock', '', 0, null, 'topbar.stock.zero_price.title', 0, 0, 0, 0, 'stock', 0, 'always', 0],
            ['quick_nav_4', 70, 'fa-user', 'fa-thin', null, 1, 'url', '/<backend>/users/usermanager', '', 0, null, 'topbar.usermanager.title', 0, 0, 1, 0, 'none', 0, 'lg', 0],
            ['quick_nav_11', 80, 'fa-user-plus', 'fa-thin', null, 1, 'url', '/<backend>/users/usermanager/user', '', 0, null, 'topbar.usermanager.add_user.title', 0, 0, 1, 0, 'none', 0, 'lg', 0],
            ['quick_nav_24', 90, 'fa-shapes', 'fa-thin', null, 1, 'url', '/<backend>/shop/orders/items', '', 0, null, 'topbar.orders.items.title', 0, 0, 1, 0, 'none', 0, 'lg', 0],
            ['quick_nav_25', 100, 'fa-cart-shopping', 'fa-thin', null, 1, 'url', '/<backend>/shop/orders/carts', '', 0, null, 'topbar.orders.carts.title', 0, 0, 1, 0, 'none', 0, 'lg', 0],
            ['quick_nav_26', 110, 'fa-money-check', 'fa-thin', null, 1, 'url', '/<backend>/shop/finance/account_operations', '', 0, null, 'topbar.finance.operations.title', 0, 0, 1, 0, 'none', 0, 'lg', 0],
            ['vin_requests', 120, 'fa-upload', 'fa-thin', null, 1, 'url', '/<backend>/requests', '', 0, null, 'topbar.vin.title', 0, 1, 0, 0, 'counter', 0, 'always', 0],
            ['order_messages', 130, 'fa-envelope', 'fa-thin', null, 1, 'url', '/<backend>/shop/orders/orders?read=0', '', 0, null, 'topbar.order_messages.title', 0, 1, 0, 0, 'counter', 0, 'always', 0],
            ['orders', 140, 'fa-bag-shopping', 'fa-thin', null, 1, 'url', '/<backend>/shop/orders/orders', '', 0, null, 'topbar.orders.title', 0, 1, 1, 0, 'counter', 0, 'always', 0],
            ['for_paid_orders', 150, 'fa-bag-shopping', 'fa-thin', null, 1, 'url', '/<backend>/shop/orders/orders', '', 0, null, 'topbar.for_paid_orders.title', 0, 1, 0, 0, 'counter', 0, 'always', 0],
            ['return_messages', 160, 'fa-envelope', 'fa-thin', null, 1, 'url', '/<backend>/shop/returns-manager?read=0', '', 0, null, 'topbar.return_messages.title', 0, 1, 0, 0, 'counter', 0, 'always', 0],
            ['returns', 170, 'fa-arrow-left', 'fa-thin', null, 1, 'url', '/<backend>/shop/returns-manager', '', 0, null, 'topbar.returns.title', 0, 1, 1, 0, 'counter', 0, 'always', 0],
            ['client_site', 180, 'fa-play', 'fa-thin', null, 1, 'url', '@domain_path', '_blank', 0, null, 'topbar.client_site.title', 0, 0, 1, 0, 'none', 1, 'always', 0],
            ['logout', 190, 'fa-arrow-right-from-bracket', 'fa-thin', null, 1, 'url', '/<backend>/logout', '', 0, null, 'topbar.logout.title', 0, 0, 1, 0, 'none', 1, 'always', 0],
        ];

        foreach ($rows as [$code, $sort, $icon, $iconStyle, $iconColor, $hasLink, $linkType, $linkRef, $linkTarget, $hasText, $textKey, $titleKey, $bgEnabled, $hasCounter, $showZero, $hasWarn, $stateSource, $showAnyway, $visibleFrom, $debugShow]) {
            $this->addSql(
                'INSERT INTO `topbar_items` (
                    `code`, `sort_order`, `icon_class`, `icon_style`, `icon_color`,
                    `has_link`, `link_type`, `link_ref`, `link_target`,
                    `has_text`, `text_key`, `title_key`,
                    `background_enabled`, `has_counter`, `show_when_counter_zero`, `has_warning_sign`,
                    `state_source`, `show_anyway`, `visible_from`, `debug_show`, `enabled`
                ) VALUES (
                    :code, :sort, :icon, :iconStyle, :iconColor,
                    :hasLink, :linkType, :linkRef, :linkTarget,
                    :hasText, :textKey, :titleKey,
                    :bgEnabled, :hasCounter, :showZero, :hasWarn,
                    :stateSource, :showAnyway, :visibleFrom, :debugShow, 1
                )',
                [
                    'code' => $code,
                    'sort' => $sort,
                    'icon' => $icon,
                    'iconStyle' => $iconStyle,
                    'iconColor' => $iconColor,
                    'hasLink' => $hasLink,
                    'linkType' => $linkType,
                    'linkRef' => $linkRef,
                    'linkTarget' => $linkTarget,
                    'hasText' => $hasText,
                    'textKey' => $textKey,
                    'titleKey' => $titleKey,
                    'bgEnabled' => $bgEnabled,
                    'hasCounter' => $hasCounter,
                    'showZero' => $showZero,
                    'hasWarn' => $hasWarn,
                    'stateSource' => $stateSource,
                    'showAnyway' => $showAnyway,
                    'visibleFrom' => $visibleFrom,
                    'debugShow' => $debugShow,
                ],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS `topbar_items`');
    }
}
