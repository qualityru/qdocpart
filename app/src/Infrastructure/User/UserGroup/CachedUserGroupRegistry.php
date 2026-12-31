<?php

namespace App\Infrastructure\User\UserGroup;

use App\Application\User\UserGroup\UserGroupRegistryInterface;
use App\Application\User\UserGroup\UserGroupTreeIndexBuilder;
use App\Domain\User\Entity\UserGroup;
use App\Domain\User\Repository\UserGroupRepositoryInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

final class CachedUserGroupRegistry implements UserGroupRegistryInterface
{
    private const CACHE_KEY = 'docpart.user_group.registry.v1';

    private const KEY_TREE_INDEX = 'selfAndDescendants';
    private const KEY_FOR_GUEST = 'guestGroupId';
    private const KEY_FOR_REGISTRATED = 'registratedGroupId';
    private const KEY_FOR_ADMIN_ROOT = 'adminRootGroupId';
    private const KEY_FOR_PERCENTAGE = 'percentageGroupIds';

    /**
     * Снимок реестра, прочитанный в рамках текущего запроса (request-scope memoization).
     *
     * @var array<string, mixed>|null
     */
    private ?array $snapshot = null;

    public function __construct(
        private UserGroupRepositoryInterface $userGroupRepository,
        private UserGroupTreeIndexBuilder $treeIndexBuilder,
        private CacheInterface $cache
    ) {}

    public function getSelfAndDescendantIds(int $groupId): array
    {
        $tree = $this->loadSnapshot()[self::KEY_TREE_INDEX];

        return $tree[$groupId] ?? [$groupId];
    }

    public function anyInSubtrees(array $groupIds, array $rootGroupIds): bool
    {
        if ($groupIds === [] || $rootGroupIds === []) {
            return false;
        }

        $expandedSubtrees = [];
        foreach ($rootGroupIds as $rootGroupId) {
            foreach ($this->getSelfAndDescendantIds($rootGroupId) as $groupId) {
                $expandedSubtrees[$groupId] = true;
            }
        }

        foreach ($groupIds as $groupId) {
            if (isset($expandedSubtrees[$groupId])) {
                return true;
            }
        }

        return false;
    }

    public function getForGuestsGroupId(): ?int
    {
        return $this->loadSnapshot()[self::KEY_FOR_GUEST];
    }

    public function getForRegistratedGroupId(): ?int
    {
        return $this->loadSnapshot()[self::KEY_FOR_REGISTRATED];
    }

    public function getForAdminRootGroupId(): ?int
    {
        return $this->loadSnapshot()[self::KEY_FOR_ADMIN_ROOT];
    }

    public function getForPercentageGroupIds(): array
    {
        return $this->loadSnapshot()[self::KEY_FOR_PERCENTAGE];
    }

    public function invalidate(): void
    {
        $this->snapshot = null;
        $this->cache->delete(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadSnapshot(): array
    {
        if ($this->snapshot !== null) {
            return $this->snapshot;
        }

        return $this->snapshot = $this->cache->get(
            self::CACHE_KEY,
            function (ItemInterface $item): array {
                $item->expiresAfter(3600);

                return $this->buildSnapshot($this->userGroupRepository->findAll());
            }
        );
    }

    /**
     * @param UserGroup[] $groups
     * @return array<string, mixed>
     */
    private function buildSnapshot(array $groups): array
    {
        $guestGroupId = null;
        $registratedGroupId = null;
        $adminRootGroupId = null;
        $percentageGroupIds = [];

        foreach ($groups as $group) {
            if ($guestGroupId === null && $group->isForGuests()) {
                $guestGroupId = $group->getId();
            }
            if ($registratedGroupId === null && $group->isForRegistrated()) {
                $registratedGroupId = $group->getId();
            }
            if ($adminRootGroupId === null && $group->isForBackend()) {
                $adminRootGroupId = $group->getId();
            }
            if ($group->isForPercentage()) {
                $percentageGroupIds[] = $group->getId();
            }
        }

        return [
            self::KEY_TREE_INDEX => $this->treeIndexBuilder->build($groups),
            self::KEY_FOR_GUEST => $guestGroupId,
            self::KEY_FOR_REGISTRATED => $registratedGroupId,
            self::KEY_FOR_ADMIN_ROOT => $adminRootGroupId,
            self::KEY_FOR_PERCENTAGE => $percentageGroupIds,
        ];
    }
}
