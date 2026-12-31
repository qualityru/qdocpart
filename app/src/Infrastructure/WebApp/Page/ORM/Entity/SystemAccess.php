<?php

namespace App\Infrastructure\WebApp\Page\ORM\Entity;

use App\Domain\User\Entity\UserGroup;

class SystemAccess
{
    private int $id;
    private string $routeName;
    private UserGroup $group;

    public function setRouteName(string $routeName): void
    {
        $this->routeName = $routeName;
    }

    public function setGroup(UserGroup $group): void
    {
        $this->group = $group;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getRouteName(): string
    {
        return $this->routeName;
    }

    public function getGroupId(): int
    {
        return $this->group->getId();
    }
}
