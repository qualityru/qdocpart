<?php

namespace App\Application\WebApp\Topbar\Query;

interface TopbarCounterQueryInterface
{
    public function countVinRequests(): int;

    public function countOrderMessages(): int;

    public function countOrders(int $managerId): int;

    public function countForPaidOrders(): int;

    public function countReturnMessages(): int;

    public function countReturns(): int;

    public function countStockLimited(): int;

    public function hasStockBadRecords(): bool;

    public function hasStockZeroPriceRecords(): bool;

    public function findForPaidStatusId(): ?int;
}
