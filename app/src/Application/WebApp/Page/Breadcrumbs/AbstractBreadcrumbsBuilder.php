<?php

namespace App\Application\WebApp\Page\Breadcrumbs;

use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Общая часть строителей крошек: определение зоны, корневого маршрута зоны
 * (page_admin_root / page_client_root) и нормализация пути.
 */
abstract class AbstractBreadcrumbsBuilder implements BreadcrumbsBuilderInterface
{
    public function __construct(
        protected WebPageAreaResolverInterface $areaResolver,
        protected SystemRouteRegistryInterface $systemRoutes,
    ) {}

    protected function rootRouteName(WebPageArea $area): string
    {
        return $area === WebPageArea::ADMIN ? 'page_admin_root' : 'page_client_root';
    }

    /**
     * Ведущий слэш, без хвостового. '/' остаётся '/'.
     */
    protected function normalizePath(string $path): string
    {
        return '/' . trim($path, '/');
    }
}
