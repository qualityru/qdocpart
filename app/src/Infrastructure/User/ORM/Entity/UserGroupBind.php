<?php

namespace App\Infrastructure\User\ORM\Entity;

class UserGroupBind
{
    private int $id;
    private int $userId;
    private int $groupId;

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getGroupId(): int
    {
        return $this->groupId;
    }
}

