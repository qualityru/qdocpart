<?php

/**
 * Lookup для системных статических маршрутов (со строгим path, без slug).
 * В БД не обращается: идентичность системной страницы - это имя ее маршрута,
 * поэтому результат содержит SystemRouteResource с route_name (берется из атрибутов маршрута).
 *
 * Указывается для всех статических системных маршрутов, если не требуется отдельная логика создания WebPageLookupResult.
*/


namespace App\Infrastructure\WebApp\Page\Lookup;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\Lookup\WebPageLookupInterface;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;
use App\Application\WebApp\Page\DTO\SystemRouteResource;
use App\Domain\WebApp\Page\Enum\PageType;

class SystemStaticPathWebPageLookup implements WebPageLookupInterface
{
    public function lookup(ResolveWebPageInput $input): ?WebPageLookupResult
    {
        $routeName = $input->getAttribute('_route');
        if (!is_string($routeName) || $routeName === '') {
            return null;
        }

        return new WebPageLookupResult(PageType::SYSTEM, new SystemRouteResource($routeName));
    }
}

