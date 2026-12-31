<?php

namespace App\Infrastructure\WebApp\Topbar\State;

use App\Application\User\Security\CurrentActor;
use App\Application\WebApp\Topbar\Query\TopbarCounterQueryInterface;
use App\Application\WebApp\Topbar\State\TopbarItemStateResolverInterface;
use App\Domain\WebApp\Topbar\DTO\TopbarItemRuntimeState;
use App\Domain\WebApp\Topbar\Entity\TopbarItem;
use App\Domain\WebApp\Topbar\Enum\TopbarStateSource;

final class CounterTopbarStateResolver implements TopbarItemStateResolverInterface
{
    public function __construct(
        private TopbarCounterQueryInterface $counterQuery,
    ) {}

    public function supports(TopbarItem $item): bool
    {
        return $item->getStateSource() === TopbarStateSource::Counter;
    }

    public function resolve(TopbarItem $item, CurrentActor $actor): TopbarItemRuntimeState
    {
        $count = match ($item->getCode()) {
            'vin_requests' => $this->counterQuery->countVinRequests(),
            'order_messages' => $this->counterQuery->countOrderMessages(),
            'orders' => $this->counterQuery->countOrders($actor->getId()),
            'for_paid_orders' => $this->counterQuery->countForPaidOrders(),
            'return_messages' => $this->counterQuery->countReturnMessages(),
            'returns' => $this->counterQuery->countReturns(),
            default => 0,
        };

        $urlQuery = null;
        if ($item->getCode() === 'for_paid_orders') {
            $statusId = $this->counterQuery->findForPaidStatusId();
            if ($statusId !== null) {
                $urlQuery = 'status_id=' . $statusId;
            }
        }

        return new TopbarItemRuntimeState(
            counter: $count,
            urlQuery: $urlQuery,
        );
    }
}
