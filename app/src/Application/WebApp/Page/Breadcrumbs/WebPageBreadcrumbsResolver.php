<?php

namespace App\Application\WebApp\Page\Breadcrumbs;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;
use App\Domain\WebApp\Page\Enum\PageType;

/**
 * Выбор строителя крошек по аналогии с _lookup/_builder:
 * 1) явный класс из route-атрибута _breadcrumbs_builder;
 * 2) дефолт по типу страницы (SYSTEM -> роутинг, CONTENT -> content).
 */
final class WebPageBreadcrumbsResolver implements WebPageBreadcrumbsResolverInterface
{
    /** @var array<string, class-string<BreadcrumbsBuilderInterface>> */
    private const DEFAULTS = [
        PageType::SYSTEM->value => StaticRouteBreadcrumbsBuilder::class,
        PageType::CONTENT->value => ContentBreadcrumbsBuilder::class,
    ];

    public function __construct(
        private BreadcrumbsBuilderRegistryInterface $registry,
    ) {}

    public function resolve(ResolveWebPageInput $input, WebPageLookupResult $lookupResult): ?BreadcrumbsBuilderInterface
    {
        $explicit = $input->getBreadcrumbsBuilderClass();
        if ($explicit !== null) {
            $builder = $this->registry->find($explicit);
            if ($builder !== null) {
                return $builder;
            }
        }

        $default = self::DEFAULTS[$lookupResult->getResourceType()->value] ?? null;
        if ($default === null) {
            return null;
        }

        return $this->registry->find($default);
    }
}
