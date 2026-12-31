<?php

namespace App\Application\WebApp\Page\Routing;

use App\Application\WebApp\Page\Routing\DTO\RouteCategory;

interface RouteCategoryProviderInterface
{
    /**
     * @return list<RouteCategory>
     */
    public function listCategories(): array;

    public function findByCode(string $code): ?RouteCategory;
}
