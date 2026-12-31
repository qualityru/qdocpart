<?php

namespace App\Application\User\Security;

use App\Application\User\UserGroup\UserGroupRegistryInterface;

final class AdminPanelAccessChecker implements AdminPanelAccessCheckerInterface
{
    public function __construct(
        private UserGroupRegistryInterface $userGroupRegistry,
    ) {}

    public function hasAccess(array $groupIds): bool
    {
        $adminRootGroupId = $this->userGroupRegistry->getForAdminRootGroupId();
        if ($adminRootGroupId === null) {
            return false;
        }

        return $this->userGroupRegistry->anyInSubtrees($groupIds, [$adminRootGroupId]);
    }
}
