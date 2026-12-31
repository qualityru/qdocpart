<?php

namespace App\Application\WebApp\Topbar\State;

use App\Application\User\Security\CurrentActor;
use App\Domain\WebApp\Topbar\DTO\TopbarItemRuntimeState;
use App\Domain\WebApp\Topbar\Entity\TopbarItem;

interface TopbarItemStateResolverInterface
{
    public function supports(TopbarItem $item): bool;

    public function resolve(TopbarItem $item, CurrentActor $actor): TopbarItemRuntimeState;
}
