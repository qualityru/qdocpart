<?php

namespace App\Application\User\UserProfile;

use App\Domain\User\Entity\UserProfileField;
use App\Domain\User\Entity\UserType;
use App\Domain\User\Exception\UserTypeNotFoundException;

interface UserProfileSchemaProviderInterface
{
    /**
     * @return UserType[]
     */
    public function getUserTypes(): array;

    /**
     * @throws UserTypeNotFoundException
     */
    public function getUserType(int $id): UserType;

    /**
     * @return UserProfileField[]
     */
    public function getAllFields(): array;

    /**
     * @return UserProfileField[]
     */
    public function getFieldsForUserType(int $userTypeId): array;

    /**
     * Дополнительные поля (main_flag = 0), видимые для типа учётной записи.
     *
     * @return UserProfileField[]
     */
    public function getAdditionalFieldsForUserType(int $userTypeId): array;

    public function invalidate(): void;
}
