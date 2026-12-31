<?php

namespace App\Application\WebApp\Page\Breadcrumbs;

interface BreadcrumbsBuilderRegistryInterface
{
    public function find(string $builderClass): ?BreadcrumbsBuilderInterface;
}
