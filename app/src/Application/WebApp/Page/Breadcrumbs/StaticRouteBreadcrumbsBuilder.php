<?php

namespace App\Application\WebApp\Page\Breadcrumbs;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;
use App\Domain\WebApp\Page\DTO\BreadcrumbItem;
use App\Domain\WebApp\Page\Entity\WebPage;
use App\Domain\WebApp\Page\Enum\BreadcrumbStatus;

/**
 * Крошки для системных (статических) страниц: цепочка целиком собирается из
 * роутинга. Корень зоны + промежуточные статические маршруты по префиксам URL
 * (prefix-walk по карте статических маршрутов) + текущая страница (h1).
 * Дыра в префиксе (нет статического маршрута) - звено пропускается.
 */
final class StaticRouteBreadcrumbsBuilder extends AbstractBreadcrumbsBuilder
{
    public function build(ResolveWebPageInput $input, WebPageLookupResult $lookupResult, WebPage $webPage): array
    {
        $path = $this->normalizePath((string) $input->getAttribute('url', ''));
        $area = $this->areaResolver->resolveFromPath($path);

        $root = $this->systemRoutes->findByName($this->rootRouteName($area));
        $rootPath = $root !== null ? $this->normalizePath($root->getPath()) : null;

        // На корне зоны крошки не показываем.
        if ($rootPath !== null && $path === $rootPath) {
            return [];
        }

        $items = [];
        if ($root !== null) {
            $items[] = new BreadcrumbItem($root->getLabel(), $rootPath, BreadcrumbStatus::Normal);
        }

        $staticByPath = $this->systemRoutes->staticRoutesByPath();
        $segments = array_values(array_filter(
            explode('/', trim($path, '/')),
            static fn (string $segment): bool => $segment !== '',
        ));

        $accumulated = '';
        $lastIndex = array_key_last($segments);
        foreach ($segments as $index => $segment) {
            $accumulated .= '/' . $segment;

            if ($rootPath !== null && $accumulated === $rootPath) {
                continue;
            }

            if ($index === $lastIndex) {
                $items[] = new BreadcrumbItem($webPage->getH1Tag(), null, BreadcrumbStatus::Normal);
                continue;
            }

            $info = $staticByPath[$accumulated] ?? null;
            if ($info === null) {
                continue;
            }

            $items[] = new BreadcrumbItem($info->getLabel(), $accumulated, BreadcrumbStatus::Normal);
        }

        return $items;
    }
}
