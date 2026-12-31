<?php

namespace App\Application\WebApp\Page\Breadcrumbs;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;
use App\Domain\WebApp\Page\DTO\BreadcrumbItem;
use App\Domain\WebApp\Page\Entity\WebPage;

/**
 * Строитель хлебных крошек. Конкретная реализация выбирается по типу страницы
 * либо по route-атрибуту _breadcrumbs_builder (аналогично _lookup/_builder).
 *
 * Вызывается уже ПОСЛЕ применения метаданных, поэтому активное (текущее) звено
 * может брать подпись из $webPage->getH1Tag().
 */
interface BreadcrumbsBuilderInterface
{
    /**
     * @return list<BreadcrumbItem>
     */
    public function build(ResolveWebPageInput $input, WebPageLookupResult $lookupResult, WebPage $webPage): array;
}
