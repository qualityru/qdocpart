<?php

namespace App\Infrastructure\WebApp\Page\Routing;

use App\Application\WebApp\Page\Routing\DTO\ManageableSystemRoute;
use App\Application\WebApp\Page\Routing\SystemRouteCatalogInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;

final class SystemRouteCatalog implements SystemRouteCatalogInterface
{
    /** @var list<ManageableSystemRoute>|null */
    private ?array $cachedRoutes = null;

    public function __construct(
        private RouterInterface $router,
    ) {}

    public function listSystemRoutes(): array
    {
        if ($this->cachedRoutes !== null) {
            return $this->cachedRoutes;
        }

        $routes = [];
        foreach ($this->router->getRouteCollection() as $name => $route) {
            if ($route->compile()->getPathVariables() !== []) {
                continue;
            }

            if (($route->getDefaults()['_system'] ?? false) !== true) {
                continue;
            }

            $defaults = $route->getDefaults();
            $routes[] = new ManageableSystemRoute(
                (string) $name,
                $this->normalizePath($route->getPath()),
                $this->resolveLabelKey($route),
                (string) ($defaults['_category'] ?? 'uncategorized'),
                ($defaults['_system_access_self_lock'] ?? false) === true,
            );
        }

        usort($routes, static function (ManageableSystemRoute $a, ManageableSystemRoute $b): int {
            $categoryCompare = strcmp($a->getCategoryCode(), $b->getCategoryCode());
            if ($categoryCompare !== 0) {
                return $categoryCompare;
            }

            return strcmp($a->getLabelKey(), $b->getLabelKey());
        });

        return $this->cachedRoutes = $routes;
    }

    private function resolveLabelKey(Route $route): string
    {
        foreach (['_h1', '_title', '_breadcrumb_label'] as $key) {
            $value = $route->getDefaults()[$key] ?? null;
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function normalizePath(string $path): string
    {
        return '/' . trim($path, '/');
    }
}
