<?php

namespace App\Application\WebApp\Page\Breadcrumbs;

use App\Application\User\Security\CurrentActorProviderInterface;
use App\Application\User\UserGroup\UserGroupRegistryInterface;
use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Application\WebApp\Page\Security\ContentAccessRepositoryInterface;
use App\Domain\WebApp\Page\DTO\BreadcrumbItem;
use App\Domain\WebApp\Page\Entity\WebPage;
use App\Domain\WebApp\Page\Enum\BreadcrumbStatus;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use App\Domain\WebApp\Page\Repository\ContentRepositoryInterface;

/**
 * Крошки для пользовательских страниц (таблица content): цепочка собирается по
 * префиксам URL. Корень зоны + узлы content (2 batch-запроса: сами узлы и их
 * права доступа) + текущая страница (h1). Промежуточные узлы:
 *  - нет записи или не опубликован -> 404-звено;
 *  - нет доступа -> 403-звено;
 *  - иначе -> подпись из content.value.
 */
final class ContentBreadcrumbsBuilder extends AbstractBreadcrumbsBuilder
{
    private const LABEL_NOT_FOUND = 'breadcrumb.not_found';
    private const LABEL_ACCESS_DENIED = 'breadcrumb.access_denied';

    public function __construct(
        WebPageAreaResolverInterface $areaResolver,
        SystemRouteRegistryInterface $systemRoutes,
        private ContentRepositoryInterface $contentRepository,
        private ContentAccessRepositoryInterface $contentAccessRepository,
        private UserGroupRegistryInterface $userGroupRegistry,
        private CurrentActorProviderInterface $currentActorProvider,
    ) {
        parent::__construct($areaResolver, $systemRoutes);
    }

    public function build(ResolveWebPageInput $input, WebPageLookupResult $lookupResult, WebPage $webPage): array
    {
        $requestUrl = ltrim((string) $input->getAttribute('url', ''), '/');
        $area = $this->areaResolver->resolveFromPath('/' . $requestUrl);
        $isFrontend = $area === WebPageArea::CLIENT;

        $root = $this->systemRoutes->findByName($this->rootRouteName($area));
        // '/backend' для admin, '' для client (корень '/').
        $rootPath = $root !== null ? rtrim($this->normalizePath($root->getPath()), '/') : '';

        // В admin URL запроса содержит сегмент adminDir, а content.url - нет: срезаем.
        $contentUrl = $requestUrl;
        if ($area === WebPageArea::ADMIN && $rootPath !== '') {
            $adminSegment = ltrim($rootPath, '/');
            if ($contentUrl === $adminSegment) {
                $contentUrl = '';
            } elseif (str_starts_with($contentUrl, $adminSegment . '/')) {
                $contentUrl = substr($contentUrl, strlen($adminSegment) + 1);
            }
        }

        if ($contentUrl === '') {
            return [];
        }

        $prefixes = $this->buildPrefixes($contentUrl);

        $contentsByUrl = $this->contentRepository->findByUrls($prefixes, $isFrontend);
        $contentIds = [];
        foreach ($contentsByUrl as $content) {
            $contentIds[] = $content->getId();
        }
        $accessByContentId = $this->contentAccessRepository->findAllowedGroupIdsByContentIds($contentIds);
        $actorGroupIds = $this->currentActorProvider->getCurrentActor()->getGroupIds();

        $items = [];
        if ($root !== null) {
            $items[] = new BreadcrumbItem($root->getLabel(), $rootPath === '' ? '/' : $rootPath, BreadcrumbStatus::Normal);
        }

        $linkPrefix = $rootPath;
        $lastIndex = array_key_last($prefixes);
        foreach ($prefixes as $index => $prefix) {
            $linkUrl = ($linkPrefix === '' ? '/' : $linkPrefix . '/') . $prefix;

            // Текущая страница уже прошла проверку доступа - активное звено = h1.
            if ($index === $lastIndex) {
                $items[] = new BreadcrumbItem($webPage->getH1Tag(), null, BreadcrumbStatus::Normal);
                continue;
            }

            $content = $contentsByUrl[$prefix] ?? null;
            if ($content === null || $content->isPublishedFlag() !== true) {
                $items[] = new BreadcrumbItem(self::LABEL_NOT_FOUND, $linkUrl, BreadcrumbStatus::NotFound);
                continue;
            }

            $allowedGroupIds = $accessByContentId[$content->getId()] ?? [];
            $hasAccess = $allowedGroupIds !== []
                && $this->userGroupRegistry->anyInSubtrees($actorGroupIds, $allowedGroupIds);
            if (!$hasAccess) {
                $items[] = new BreadcrumbItem(self::LABEL_ACCESS_DENIED, $linkUrl, BreadcrumbStatus::Forbidden);
                continue;
            }

            $items[] = new BreadcrumbItem((string) $content->getValue(), $linkUrl, BreadcrumbStatus::Normal);
        }

        return $items;
    }

    /**
     * 'shop/cat/item' -> ['shop', 'shop/cat', 'shop/cat/item']
     *
     * @return list<string>
     */
    private function buildPrefixes(string $url): array
    {
        $prefixes = [];
        $accumulated = '';
        foreach (explode('/', $url) as $segment) {
            $accumulated = $accumulated === '' ? $segment : $accumulated . '/' . $segment;
            $prefixes[] = $accumulated;
        }

        return $prefixes;
    }
}
