<?php

namespace App\Application\WebApp\Page\Context;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\User\Security\AdminPanelAccessCheckerInterface;
use App\Application\User\Security\CurrentActor;
use App\Application\User\Security\CurrentActorProviderInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use App\Domain\WebApp\Page\DTO\WebPageContextData;

abstract class AbstractWebPageContextBuilder implements WebPageContextBuilderInterface
{
    public function __construct(
        protected CurrentActorProviderInterface $currentActorProvider,
        protected AdminPanelAccessCheckerInterface $adminPanelAccessChecker,
    ) {}

    abstract protected function getArea(): WebPageArea;

    abstract protected function resolveCartItemsCount(CurrentActor $actor): ?int;

    /**
     * Меню оболочки для зоны, проиндексированные по коду (см. WebPageContextData::$menus).
     * Единый механизм для admin/client: каждая зона отдаёт свой набор меню.
     *
     * @return array<string, list<\App\Domain\WebApp\Menu\Contract\MenuNodeInterface>>
     */
    abstract protected function resolveMenus(CurrentActor $actor): array;

    public function build(ResolveWebPageInput $input): WebPageContextData
    {
        $actor = $this->currentActorProvider->getCurrentActor();

        return new WebPageContextData(
            area: $this->getArea(),
            authenticated: $actor->isAuthenticated(),
            userDisplayName: $actor->getDisplayName(),
            hasAdminAccess: $this->adminPanelAccessChecker->hasAccess($actor->getGroupIds()),
            cartItemsCount: $this->resolveCartItemsCount($actor),
            menus: $this->resolveMenus($actor),
        );
    }
}
