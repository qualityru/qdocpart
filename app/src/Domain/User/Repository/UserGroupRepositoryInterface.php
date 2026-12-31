<?php

namespace App\Domain\User\Repository;

use App\Domain\User\Entity\UserGroup;

interface UserGroupRepositoryInterface
{
    /**
     * Найти группы по пользователю
     *
     * @param int $userId
     * @return UserGroup[]
     */
    public function findAllByUserId(int $userId) : array;

    /**
     * Найти все группы (всё дерево одним запросом).
     *
     * @return UserGroup[]
     */
    public function findAll() : array;
}

?>