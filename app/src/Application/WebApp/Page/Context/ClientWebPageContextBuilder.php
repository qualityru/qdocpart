<?php

namespace App\Application\WebApp\Page\Context;

use App\Application\User\Security\CurrentActor;
use App\Domain\WebApp\Page\Enum\WebPageArea;

final class ClientWebPageContextBuilder extends AbstractWebPageContextBuilder
{
    protected function getArea(): WebPageArea
    {
        return WebPageArea::CLIENT;
    }

    protected function resolveCartItemsCount(CurrentActor $actor): ?int
    {
        // TODO: получать из сервиса корзины, когда клиентская часть переедет на Symfony.
        return 0;
    }

    protected function resolveMenus(CurrentActor $actor): array
    {
        // TODO: меню клиентской части (несколько по кодам), когда переедет на Symfony.
        return [];
    }
}
