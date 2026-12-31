<?php

namespace App\Infrastructure\WebApp\Page\Breadcrumbs;

use App\Application\WebApp\Page\Breadcrumbs\BreadcrumbsBuilderInterface;
use App\Application\WebApp\Page\Breadcrumbs\BreadcrumbsBuilderRegistryInterface;
use Psr\Container\ContainerInterface;

/**
 * Реестр строителей крошек. Зеркало WebPageBuilderRegistry: строители берутся
 * из tagged-locator по имени класса (route-атрибут _breadcrumbs_builder / дефолт).
 */
class BreadcrumbsBuilderRegistry implements BreadcrumbsBuilderRegistryInterface
{
    public function __construct(
        private ContainerInterface $breadcrumbsBuilders,
    ) {}

    public function find(string $builderClass): ?BreadcrumbsBuilderInterface
    {
        if (!$this->breadcrumbsBuilders->has($builderClass)) {
            return null;
        }

        $builder = $this->breadcrumbsBuilders->get($builderClass);
        if (!$builder instanceof BreadcrumbsBuilderInterface) {
            return null;
        }

        return $builder;
    }
}
