<?php

namespace App\Application\WebApp\Menu\Security;

use App\Application\User\Security\CurrentActorProviderInterface;
use App\Application\User\UserGroup\UserGroupRegistryInterface;
use App\Application\WebApp\Page\Breadcrumbs\SystemRouteRegistryInterface;
use App\Application\WebApp\Page\Security\ContentAccessRepositoryInterface;
use App\Application\WebApp\Page\Security\SystemAccessRepositoryInterface;
use App\Domain\WebApp\Menu\Contract\MenuNodeInterface;
use App\Domain\WebApp\Page\Repository\ContentRepositoryInterface;

/**
 * Обрезка недоступных узлов древовидного меню (порт legacy is_anable + show_anyway,
 * обобщённый на дерево и на новую модель доступа Symfony).
 *
 * Правила видимости узла со ссылкой:
 *  - show_anyway или внешняя ссылка -> виден всегда;
 *  - системный маршрут (сопоставление по резолвнутому пути) -> проверка system_access;
 *  - иначе content (по «чистому» URL без <backend> и без query) -> проверка content_access;
 *  - не найден ни как маршрут, ни как content -> скрыт (как legacy).
 * Ветвь-заголовок (url = null) видна только при наличии видимых потомков.
 *
 * Доступ проверяется батчево: число запросов не зависит от размера/глубины дерева.
 */
final class MenuAccessFilter implements MenuAccessFilterInterface
{
    public function __construct(
        private SystemRouteRegistryInterface $systemRoutes,
        private SystemAccessRepositoryInterface $systemAccessRepository,
        private ContentRepositoryInterface $contentRepository,
        private ContentAccessRepositoryInterface $contentAccessRepository,
        private UserGroupRegistryInterface $userGroupRegistry,
        private CurrentActorProviderInterface $currentActorProvider,
    ) {}

    public function filter(array $nodes): array
    {
        // 1. Собираем все узлы, у которых есть ссылка (листья и кликабельные ветви).
        $urlNodes = [];
        $this->collectUrlNodes($nodes, $urlNodes);

        $staticByPath = $this->systemRoutes->staticRoutesByPath();

        $decision = [];          // spl_object_id => bool (готовое решение по узлу-ссылке)
        $pending = [];           // spl_object_id => классификация для отложенной batch-проверки
        $routeNames = [];        // set имён системных маршрутов
        $adminContentUrls = [];  // set «чистых» URL зоны admin (is_frontend = 0)
        $clientContentUrls = []; // set «чистых» URL зоны client (is_frontend = 1)

        // 2. Классифицируем каждый узел-ссылку.
        foreach ($urlNodes as $node) {
            $oid = spl_object_id($node);
            $rawUrl = trim((string) $node->getMenuUrl());

            if ($rawUrl === '') {
                $decision[$oid] = false;
                continue;
            }

            if ($node->isShowAnyway() || $this->isExternal($rawUrl)) {
                $decision[$oid] = true;
                continue;
            }

            // Системный маршрут? Сопоставляем по уже резолвнутому пути.
            $resolved = $node->getMenuResolvedUrl();
            $systemPath = $resolved !== null ? $this->normalizePath($this->stripQuery($resolved)) : null;
            if ($systemPath !== null && isset($staticByPath[$systemPath])) {
                $routeName = $staticByPath[$systemPath]->getName();
                $pending[$oid] = ['type' => 'system', 'route' => $routeName];
                $routeNames[$routeName] = true;
                continue;
            }

            // Иначе - content по «чистому» URL (без <backend> и без query).
            $isAdmin = str_contains($rawUrl, '<backend>');
            $contentUrl = ltrim(str_replace('<backend>/', '', $this->stripQuery($rawUrl)), '/');
            if ($contentUrl === '') {
                $decision[$oid] = false;
                continue;
            }

            $pending[$oid] = ['type' => 'content', 'admin' => $isAdmin, 'url' => $contentUrl];
            if ($isAdmin) {
                $adminContentUrls[$contentUrl] = true;
            } else {
                $clientContentUrls[$contentUrl] = true;
            }
        }

        // 3. Batch-запросы (независимо от числа кнопок).
        $systemAccess = $this->systemAccessRepository->findAllowedGroupIdsByRouteNames(array_keys($routeNames));
        $adminContent = $this->contentRepository->findByUrls(array_keys($adminContentUrls), false);
        $clientContent = $this->contentRepository->findByUrls(array_keys($clientContentUrls), true);

        $contentIds = [];
        foreach ($adminContent as $content) {
            $contentIds[] = $content->getId();
        }
        foreach ($clientContent as $content) {
            $contentIds[] = $content->getId();
        }
        $contentAccess = $this->contentAccessRepository->findAllowedGroupIdsByContentIds($contentIds);

        $actorGroupIds = $this->currentActorProvider->getCurrentActor()->getGroupIds();

        // 4. Отложенные решения.
        foreach ($pending as $oid => $info) {
            if ($info['type'] === 'system') {
                $decision[$oid] = $this->isAllowed($actorGroupIds, $systemAccess[$info['route']] ?? []);
                continue;
            }

            $bucket = $info['admin'] ? $adminContent : $clientContent;
            $content = $bucket[$info['url']] ?? null;
            if ($content === null) {
                $decision[$oid] = false; // нет страницы -> скрываем (как legacy)
                continue;
            }

            $decision[$oid] = $this->isAllowed($actorGroupIds, $contentAccess[$content->getId()] ?? []);
        }

        // 5. Рекурсивная обрезка снизу вверх.
        return $this->prune($nodes, $decision);
    }

    /**
     * @param list<MenuNodeInterface> $nodes
     * @param list<MenuNodeInterface> $acc
     */
    private function collectUrlNodes(array $nodes, array &$acc): void
    {
        foreach ($nodes as $node) {
            if ($node->getMenuUrl() !== null) {
                $acc[] = $node;
            }
            $this->collectUrlNodes($node->getMenuChildren(), $acc);
        }
    }

    /**
     * @param list<MenuNodeInterface> $nodes
     * @param array<int, bool> $decision
     * @return list<MenuNodeInterface>
     */
    private function prune(array $nodes, array $decision): array
    {
        $out = [];
        foreach ($nodes as $node) {
            $children = $this->prune($node->getMenuChildren(), $decision);
            $node->setMenuChildren($children);

            $selfVisible = $node->getMenuUrl() !== null && ($decision[spl_object_id($node)] ?? false);

            if ($selfVisible || $children !== []) {
                $out[] = $node;
            }
        }

        return $out;
    }

    /**
     * @param list<int> $actorGroupIds
     * @param list<int> $allowedRootGroupIds явные группы из system_access / content_access
     */
    private function isAllowed(array $actorGroupIds, array $allowedRootGroupIds): bool
    {
        return $allowedRootGroupIds !== []
            && $this->userGroupRegistry->anyInSubtrees($actorGroupIds, $allowedRootGroupIds);
    }

    private function isExternal(string $url): bool
    {
        return str_starts_with($url, '//')
            || preg_match('~^[a-z][a-z0-9+.\-]*://~i', $url) === 1;
    }

    private function stripQuery(string $url): string
    {
        foreach (['?', '#'] as $separator) {
            $pos = strpos($url, $separator);
            if ($pos !== false) {
                $url = substr($url, 0, $pos);
            }
        }

        return $url;
    }

    private function normalizePath(string $path): string
    {
        return '/' . trim($path, '/');
    }
}
