<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260721130000 extends AbstractMigration
{
    /** @var array<string, string> code => visible_from */
    private const VISIBLE_FROM_BY_CODE = [
        'ssl' => 'xl',
        'comms_email' => 'xl',
        'comms_sms' => 'xl',
        'stock_limited' => 'lg',
        'stock_bad' => 'lg',
        'stock_zero_price' => 'md',
        'quick_nav_4' => 'lg',
        'quick_nav_11' => 'lg',
        'quick_nav_24' => 'lg',
        'quick_nav_25' => 'lg',
        'quick_nav_26' => 'lg',
        'vin_requests' => 'lg',
        'order_messages' => 'lg',
        'orders' => 'md',
        'for_paid_orders' => 'lg',
        'return_messages' => 'lg',
        'returns' => 'md',
        'client_site' => 'always',
        'logout' => 'always',
    ];

    /** @var array<string, string> seed defaults from Version20260720180000 */
    private const PREVIOUS_VISIBLE_FROM_BY_CODE = [
        'ssl' => 'xl',
        'comms_email' => 'xl',
        'comms_sms' => 'xl',
        'stock_limited' => 'always',
        'stock_bad' => 'always',
        'stock_zero_price' => 'always',
        'quick_nav_4' => 'lg',
        'quick_nav_11' => 'lg',
        'quick_nav_24' => 'lg',
        'quick_nav_25' => 'lg',
        'quick_nav_26' => 'lg',
        'vin_requests' => 'always',
        'order_messages' => 'always',
        'orders' => 'always',
        'for_paid_orders' => 'always',
        'return_messages' => 'always',
        'returns' => 'always',
        'client_site' => 'always',
        'logout' => 'always',
    ];

    public function getDescription(): string
    {
        return 'Update topbar_items.visible_from per responsive layout spec.';
    }

    public function up(Schema $schema): void
    {
        foreach (self::VISIBLE_FROM_BY_CODE as $code => $visibleFrom) {
            $this->addSql(
                'UPDATE `topbar_items` SET `visible_from` = :visibleFrom WHERE `code` = :code',
                ['visibleFrom' => $visibleFrom, 'code' => $code],
            );
        }
    }

    public function down(Schema $schema): void
    {
        foreach (self::PREVIOUS_VISIBLE_FROM_BY_CODE as $code => $visibleFrom) {
            $this->addSql(
                'UPDATE `topbar_items` SET `visible_from` = :visibleFrom WHERE `code` = :code',
                ['visibleFrom' => $visibleFrom, 'code' => $code],
            );
        }
    }
}
