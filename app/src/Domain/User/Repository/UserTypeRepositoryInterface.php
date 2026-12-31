<?php

namespace App\Domain\User\Repository;

use App\Domain\User\Entity\UserType;
use App\Domain\User\Exception\UserTypeNotFoundException;

interface UserTypeRepositoryInterface
{
    /**
     * @return UserType[]
     */
    public function findAll(): array;

    /**
     * @throws UserTypeNotFoundException
     */
    public function findById(int $id): UserType;
}
