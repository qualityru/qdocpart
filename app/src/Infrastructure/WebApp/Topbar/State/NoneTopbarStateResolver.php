<?php

namespace App\Infrastructure\WebApp\Topbar\State;

use App\Application\User\Security\CurrentActor;
use App\Application\WebApp\Topbar\State\TopbarItemStateResolverInterface;
use App\Domain\WebApp\Topbar\DTO\TopbarItemRuntimeState;
use App\Domain\WebApp\Topbar\Entity\TopbarItem;
use App\Domain\WebApp\Topbar\Enum\TopbarStateSource;

final class NoneTopbarStateResolver implements TopbarItemStateResolverInterface
{
    public function supports(TopbarItem $item): bool
    {
        return $item->getStateSource() === TopbarStateSource::None;
    }

    public function resolve(TopbarItem $item, CurrentActor $actor): TopbarItemRuntimeState
    {
        return new TopbarItemRuntimeState();
    }
}
