<?php

namespace App\Application\User\UserGroup;

use App\Domain\User\Entity\UserGroup;
use App\Domain\User\Repository\UserGroupRepositoryInterface;

final class UserGroupTreeViewBuilder
{
    public function __construct(
        private UserGroupRepositoryInterface $userGroupRepository,
        private UserGroupRegistryInterface $userGroupRegistry,
    ) {}

    /**
     * Иерархическое дерево групп для UI.
     *
     * @return list<array<string, mixed>>
     */
    public function buildTree(): array
    {
        $groups = $this->userGroupRepository->findAll();
        usort($groups, static function (UserGroup $a, UserGroup $b): int {
            $levelCompare = ($a->getLevel() ?? 0) <=> ($b->getLevel() ?? 0);
            if ($levelCompare !== 0) {
                return $levelCompare;
            }

            return ($a->getOrder() ?? 0) <=> ($b->getOrder() ?? 0);
        });

        /** @var array<int, true> $adminSubtreeIds */
        $adminSubtreeIds = [];
        $adminRootGroupId = $this->userGroupRegistry->getForAdminRootGroupId();
        if ($adminRootGroupId !== null) {
            foreach ($this->userGroupRegistry->getSelfAndDescendantIds($adminRootGroupId) as $groupId) {
                $adminSubtreeIds[$groupId] = true;
            }
        }

        /** @var array<int, array<string, mixed>> $indexed */
        $indexed = [];
        foreach ($groups as $group) {
            $groupId = $group->getId();
            $indexed[$groupId] = [
                'id' => $groupId,
                'name' => (string) ($group->getName() ?? ''),
                'parentId' => (int) ($group->getParentId() ?? 0),
                'level' => (int) ($group->getLevel() ?? 0),
                'forBackend' => (bool) $group->isForBackend(),
                'inAdminSubtree' => isset($adminSubtreeIds[$groupId]),
                'children' => [],
            ];
        }

        $roots = [];
        foreach ($indexed as $id => $node) {
            $parentId = $node['parentId'];
            if ($parentId > 0 && isset($indexed[$parentId])) {
                $indexed[$parentId]['children'][] = &$indexed[$id];
            } else {
                $roots[] = &$indexed[$id];
            }
        }
        unset($node);

        return $roots;
    }
}
