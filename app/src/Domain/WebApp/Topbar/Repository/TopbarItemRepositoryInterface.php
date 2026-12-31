<?php

namespace App\Domain\WebApp\Topbar\Repository;

use App\Domain\WebApp\Topbar\Entity\TopbarItem;

interface TopbarItemRepositoryInterface
{
    /**
     * @return list<TopbarItem>
     */
    public function findAllEnabledOrdered(): array;
}
