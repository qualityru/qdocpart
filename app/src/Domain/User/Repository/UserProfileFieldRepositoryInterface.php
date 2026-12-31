<?php

namespace App\Domain\User\Repository;

use App\Domain\User\Entity\UserProfileField;

interface UserProfileFieldRepositoryInterface
{
    /**
     * @return UserProfileField[]
     */
    public function findAll(): array;

    /**
     * Поля, значения которых хранятся в users_profiles (main_flag = 0).
     *
     * @return UserProfileField[]
     */
    public function findAdditionalFields(): array;

    public function findByName(string $name): ?UserProfileField;
}
