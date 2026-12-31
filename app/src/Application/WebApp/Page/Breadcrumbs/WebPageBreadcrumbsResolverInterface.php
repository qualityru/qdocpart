<?php

namespace App\Application\WebApp\Page\Breadcrumbs;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;

interface WebPageBreadcrumbsResolverInterface
{
    /**
     * Выбрать строитель крошек: сначала по route-атрибуту _breadcrumbs_builder,
     * иначе - дефолт по типу страницы. null - если подходящего нет.
     */
    public function resolve(ResolveWebPageInput $input, WebPageLookupResult $lookupResult): ?BreadcrumbsBuilderInterface;
}
