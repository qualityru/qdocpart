<?php

namespace App\Application\WebApp\Page\Context;

use App\Application\User\Security\AdminPanelAccessCheckerInterface;
use App\Application\User\Security\CurrentActor;
use App\Application\User\Security\CurrentActorProviderInterface;
use App\Application\WebApp\Menu\MenuCode;
use App\Application\WebApp\Menu\MenuProviderInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;

final class AdminWebPageContextBuilder extends AbstractWebPageContextBuilder
{
    public function __construct(
        CurrentActorProviderInterface $currentActorProvider,
        AdminPanelAccessCheckerInterface $adminPanelAccessChecker,
        private MenuProviderInterface $menuProvider,
    ) {
        parent::__construct($currentActorProvider, $adminPanelAccessChecker);
    }

    protected function getArea(): WebPageArea
    {
        return WebPageArea::ADMIN;
    }

    protected function resolveCartItemsCount(CurrentActor $actor): ?int
    {
        return null;
    }

    protected function resolveMenus(CurrentActor $actor): array
    {
        return [
            MenuCode::AdminControlPanel->value => $this->menuProvider->getAccessibleMenu(MenuCode::AdminControlPanel->value),
        ];
    }
}
