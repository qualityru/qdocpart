<?php

namespace App\Application\User\Security;

interface AdminPanelAccessCheckerInterface
{
    /**
     * @param list<int> $groupIds
     */
    public function hasAccess(array $groupIds): bool;
}
