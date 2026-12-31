<?php

namespace App\Application\WebApp\Page\Routing;

use App\Application\WebApp\Page\Routing\DTO\ManageableSystemRoute;

interface SystemRouteCatalogInterface
{
    /**
     * Статические системные маршруты (_system: true).
     *
     * @return list<ManageableSystemRoute>
     */
    public function listSystemRoutes(): array;
}
