<?php

namespace App\Infrastructure\WebApp\Page\Routing;

use App\Application\WebApp\Page\Routing\DTO\RouteCategory;
use App\Application\WebApp\Page\Routing\RouteCategoryProviderInterface;

final class RouteCategoryProvider implements RouteCategoryProviderInterface
{
    /**
     * @param array<string, array{label?: string, order?: int}> $routeCategories
     */
    public function __construct(
        private array $routeCategories,
    ) {}

    public function listCategories(): array
    {
        $categories = [];
        foreach ($this->routeCategories as $code => $config) {
            $categories[] = new RouteCategory(
                (string) $code,
                (string) ($config['label'] ?? $code),
                (int) ($config['order'] ?? 0),
            );
        }

        usort($categories, static fn (RouteCategory $a, RouteCategory $b): int => $a->getOrder() <=> $b->getOrder());

        return $categories;
    }

    public function findByCode(string $code): ?RouteCategory
    {
        foreach ($this->listCategories() as $category) {
            if ($category->getCode() === $code) {
                return $category;
            }
        }

        return null;
    }
}
