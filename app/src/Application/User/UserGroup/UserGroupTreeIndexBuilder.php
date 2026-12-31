<?php

namespace App\Application\User\UserGroup;

use App\Domain\User\Entity\UserGroup;

class UserGroupTreeIndexBuilder
{
    /**
     * Построить индекс вида: id группы => [id группы + id всех вложенных в нее групп].
     *
     * @param UserGroup[] $groups
     * @return array<int, list<int>>
     */
    public function build(array $groups): array
    {
        $childrenByParentId = [];
        $groupIds = [];
        foreach ($groups as $group) {
            $groupId = $group->getId();
            $groupIds[] = $groupId;
            $childrenByParentId[$group->getParentId()][] = $groupId;
        }

        $index = [];
        foreach ($groupIds as $groupId) {
            $index[$groupId] = $this->collectSelfAndDescendants($groupId, $childrenByParentId);
        }

        return $index;
    }

    /**
     * @param array<int, list<int>> $childrenByParentId
     * @return list<int>
     */
    private function collectSelfAndDescendants(int $groupId, array $childrenByParentId): array
    {
        $collected = [];
        $visited = [];
        $stack = [$groupId];

        while ($stack) {
            $current = array_pop($stack);
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;
            $collected[] = $current;

            foreach ($childrenByParentId[$current] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }

        return $collected;
    }
}
