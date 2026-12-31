<?php

namespace App\Application\WebApp\Page\Security;

use App\Application\User\Security\CurrentActorProviderInterface;
use App\Application\User\UserGroup\UserGroupRegistryInterface;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Application\WebApp\Page\Routing\DTO\ManageableSystemRoute;
use App\Application\WebApp\Page\Routing\SystemRouteCatalogInterface;
use App\Application\WebApp\Page\Security\Exception\SystemAccessSaveException;
use App\Domain\User\Repository\UserGroupRepositoryInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;

final class SystemAccessSaveHandler
{
    public function __construct(
        private SystemRouteCatalogInterface $systemRouteCatalog,
        private SystemAccessRepositoryInterface $systemAccessRepository,
        private UserGroupRepositoryInterface $userGroupRepository,
        private UserGroupRegistryInterface $userGroupRegistry,
        private WebPageAreaResolverInterface $webPageAreaResolver,
        private CurrentActorProviderInterface $currentActorProvider,
    ) {}

    /**
     * @param array<string, mixed> $rawAccessByRoute
     */
    public function save(array $rawAccessByRoute): void
    {
        $accessByRoute = $this->normalizeAndValidate($rawAccessByRoute);
        $this->systemAccessRepository->replaceAllowedGroupIdsByRouteNames($accessByRoute);
    }

    /**
     * @param array<string, mixed> $rawAccessByRoute
     *
     * @return array<string, list<int>>
     */
    private function normalizeAndValidate(array $rawAccessByRoute): array
    {
        $manageableRoutes = $this->indexManageableRoutes();
        if ($manageableRoutes === []) {
            return [];
        }

        /** @var array<int, true> $validGroupIds */
        $validGroupIds = [];
        foreach ($this->userGroupRepository->findAll() as $group) {
            $validGroupIds[$group->getId()] = true;
        }

        /** @var array<int, true> $adminSubtreeIds */
        $adminSubtreeIds = [];
        $adminRootGroupId = $this->userGroupRegistry->getForAdminRootGroupId();
        if ($adminRootGroupId !== null) {
            foreach ($this->userGroupRegistry->getSelfAndDescendantIds($adminRootGroupId) as $groupId) {
                $adminSubtreeIds[$groupId] = true;
            }
        }

        $actorGroupIds = array_values(array_map(
            'intval',
            $this->currentActorProvider->getCurrentActor()->getGroupIds(),
        ));

        $normalized = [];
        foreach ($manageableRoutes as $routeName => $route) {
            if (!array_key_exists($routeName, $rawAccessByRoute)) {
                throw new SystemAccessSaveException('system_access.error.invalid_payload');
            }

            $rawGroupIds = $rawAccessByRoute[$routeName];
            if (!is_array($rawGroupIds)) {
                throw new SystemAccessSaveException('system_access.error.invalid_payload');
            }

            $groupIds = [];
            foreach ($rawGroupIds as $rawGroupId) {
                if (!is_int($rawGroupId) && !(is_string($rawGroupId) && ctype_digit($rawGroupId))) {
                    throw new SystemAccessSaveException('system_access.error.invalid_payload');
                }

                $groupId = (int) $rawGroupId;
                if (!isset($validGroupIds[$groupId])) {
                    throw new SystemAccessSaveException('system_access.error.unknown_group', [
                        '%group%' => (string) $groupId,
                    ]);
                }

                if ($this->isAdminRoute($route->getPath()) && !isset($adminSubtreeIds[$groupId])) {
                    throw new SystemAccessSaveException('system_access.error.invalid_group_for_route', [
                        '%route%' => $routeName,
                        '%group%' => (string) $groupId,
                    ]);
                }

                $groupIds[] = $groupId;
            }

            $groupIds = array_values(array_unique($groupIds));
            if ($route->isSelfLock()) {
                $this->assertSelfLockNotViolated($groupIds, $actorGroupIds);
            }

            $normalized[$routeName] = $groupIds;
        }

        return $normalized;
    }

    /**
     * @return array<string, ManageableSystemRoute>
     */
    private function indexManageableRoutes(): array
    {
        $indexed = [];
        foreach ($this->systemRouteCatalog->listSystemRoutes() as $route) {
            $indexed[$route->getName()] = $route;
        }

        return $indexed;
    }

    /**
     * @param list<int> $groupIds
     * @param list<int> $actorGroupIds
     */
    private function assertSelfLockNotViolated(array $groupIds, array $actorGroupIds): void
    {
        foreach ($groupIds as $groupId) {
            if (in_array($groupId, $actorGroupIds, true)) {
                return;
            }
        }

        throw new SystemAccessSaveException('system_access.error.self_lock');
    }

    private function isAdminRoute(string $path): bool
    {
        return $this->webPageAreaResolver->resolveFromPath($path) === WebPageArea::ADMIN;
    }
}
