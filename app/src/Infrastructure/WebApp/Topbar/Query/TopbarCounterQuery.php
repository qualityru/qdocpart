<?php

namespace App\Infrastructure\WebApp\Topbar\Query;

use App\Application\WebApp\Topbar\Query\TopbarCounterQueryInterface;
use Doctrine\DBAL\Connection;

final class TopbarCounterQuery implements TopbarCounterQueryInterface
{
    public function __construct(
        private Connection $connection,
    ) {}

    public function countVinRequests(): int
    {
        return $this->fetchCount('SELECT COUNT(*) FROM `users_vin` WHERE `viewed` = 0');
    }

    public function countOrderMessages(): int
    {
        return $this->fetchCount(
            'SELECT COUNT(*) FROM `shop_orders_messages` WHERE `read` = 0 AND `is_customer` = 1 AND `order_id` > 0',
        );
    }

    public function countOrders(int $managerId): int
    {
        return $this->fetchCount(
            'SELECT COUNT(`id`) FROM `shop_orders_viewed` WHERE `user_id` = ? AND `viewed_flag` = 0',
            [$managerId],
        );
    }

    public function countForPaidOrders(): int
    {
        return $this->fetchCount(
            'SELECT COUNT(*) FROM `shop_orders` WHERE `status` IN (SELECT `id` FROM `shop_orders_statuses_ref` WHERE `for_paid` = 1)',
        );
    }

    public function countReturnMessages(): int
    {
        return $this->fetchCount(
            'SELECT COUNT(*) FROM `shop_orders_messages` WHERE `read` = 0 AND `is_customer` = 1 AND `return_id` > 0',
        );
    }

    public function countReturns(): int
    {
        return $this->fetchCount(
            'SELECT COUNT(*) FROM `shop_orders_returns` WHERE `status_id` = (
                SELECT `id` FROM `shop_orders_returns_statuses` WHERE `caption` = ?
            )',
            ['Оформлена'],
        );
    }

    public function countStockLimited(): int
    {
        return $this->fetchCount(
            'SELECT COUNT(`id`) FROM `shop_catalogue_products` WHERE `min_limit_status` = ?',
            ['1'],
        );
    }

    public function hasStockBadRecords(): bool
    {
        $exists = $this->connection->fetchOne(
            'SELECT `id` FROM `shop_storages_data` WHERE `price` <= 0 AND `exist` <= 0 LIMIT 1',
        );

        if ($exists !== false) {
            return true;
        }

        $orphan = $this->connection->fetchOne(
            'SELECT `id` FROM `shop_catalogue_products` WHERE `id` NOT IN (SELECT DISTINCT `product_id` FROM `shop_storages_data`) LIMIT 1',
        );

        return $orphan !== false;
    }

    public function hasStockZeroPriceRecords(): bool
    {
        $exists = $this->connection->fetchOne(
            'SELECT `id` FROM `shop_storages_data` WHERE `price` > 0 AND `exist` <= 0 LIMIT 1',
        );

        return $exists !== false;
    }

    public function findForPaidStatusId(): ?int
    {
        $id = $this->connection->fetchOne(
            'SELECT `id` FROM `shop_orders_statuses_ref` WHERE `for_paid` = 1 LIMIT 1',
        );

        return $id === false ? null : (int) $id;
    }

    /**
     * @param list<mixed> $params
     */
    private function fetchCount(string $sql, array $params = []): int
    {
        return (int) $this->connection->fetchOne($sql, $params);
    }
}
