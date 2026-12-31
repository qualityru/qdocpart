<?php

namespace App\Infrastructure\WebApp\Topbar\State;

use App\Application\User\Security\CurrentActor;
use App\Application\WebApp\Topbar\Query\TopbarCounterQueryInterface;
use App\Application\WebApp\Topbar\State\TopbarItemStateResolverInterface;
use App\Domain\WebApp\Topbar\DTO\TopbarItemRuntimeState;
use App\Domain\WebApp\Topbar\Entity\TopbarItem;
use App\Domain\WebApp\Topbar\Enum\TopbarStateSource;

final class StockTopbarStateResolver implements TopbarItemStateResolverInterface
{
    public function __construct(
        private TopbarCounterQueryInterface $counterQuery,
    ) {}

    public function supports(TopbarItem $item): bool
    {
        return $item->getStateSource() === TopbarStateSource::Stock;
    }

    public function resolve(TopbarItem $item, CurrentActor $actor): TopbarItemRuntimeState
    {
        return match ($item->getCode()) {
            'stock_limited' => new TopbarItemRuntimeState(
                visible: $this->counterQuery->countStockLimited() > 0,
                counter: $this->counterQuery->countStockLimited(),
            ),
            'stock_bad' => new TopbarItemRuntimeState(
                visible: $this->counterQuery->hasStockBadRecords(),
            ),
            'stock_zero_price' => new TopbarItemRuntimeState(
                visible: $this->counterQuery->hasStockZeroPriceRecords(),
            ),
            default => new TopbarItemRuntimeState(visible: false),
        };
    }
}
