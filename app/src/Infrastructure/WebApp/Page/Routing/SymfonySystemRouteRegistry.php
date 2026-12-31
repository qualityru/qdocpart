<?php

namespace App\Infrastructure\WebApp\Page\Routing;

use App\Application\WebApp\Page\Breadcrumbs\SystemRouteRegistryInterface;
use App\Application\WebApp\Page\DTO\SystemRouteInfo;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;

/**
 * Доступ к системным маршрутам через Symfony Router.
 * Параметры вида %docpart_admin_dir% в путях уже разрешены в RouteCollection.
 */
final class SymfonySystemRouteRegistry implements SystemRouteRegistryInterface
{
    /** @var array<string, SystemRouteInfo>|null */
    private ?array $staticByPath = null;

    public function __construct(
        private RouterInterface $router,
    ) {}

    public function staticRoutesByPath(): array
    {
        if ($this->staticByPath !== null) {
            return $this->staticByPath;
        }

        $map = [];
        foreach ($this->router->getRouteCollection() as $name => $route) {
            // Только полностью статические маршруты (без плейсхолдеров).
            if ($route->compile()->getPathVariables() !== []) {
                continue;
            }

            $path = $this->normalizePath($route->getPath());
            $map[$path] = new SystemRouteInfo($name, $path, $this->resolveLabel($route));
        }

        return $this->staticByPath = $map;
    }

    public function findByName(string $name): ?SystemRouteInfo
    {
        $route = $this->router->getRouteCollection()->get($name);
        if ($route === null) {
            return null;
        }

        return new SystemRouteInfo($name, $this->normalizePath($route->getPath()), $this->resolveLabel($route));
    }

    private function resolveLabel(Route $route): string
    {
        $defaults = $route->getDefaults();
        foreach (['_breadcrumb_label', '_h1', '_title'] as $key) {
            $value = $defaults[$key] ?? null;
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
