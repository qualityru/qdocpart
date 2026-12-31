<?php

namespace App\Application\WebApp\Page\Breadcrumbs;

use App\Application\WebApp\Page\DTO\SystemRouteInfo;

/**
 * Доступ к системным маршрутам (роутинг Symfony) для построения хлебных крошек.
 * Реализация - в Infrastructure, чтобы Application не зависел от компонента Routing.
 */
interface SystemRouteRegistryInterface
{
    /**
     * Полностью статические маршруты (без плейсхолдеров), проиндексированные
     * по нормализованному пути. Используется для prefix-walk.
     *
     * @return array<string, SystemRouteInfo>
     */
    public function staticRoutesByPath(): array;

    /**
     * Маршрут по имени (например, page_admin_root / page_client_root - корни зон).
     */
    public function findByName(string $name): ?SystemRouteInfo;
}
