<?php

namespace App\Domain\User\Repository;

use App\Domain\User\Model\UserProfile;

interface UserProfileRepositoryInterface
{
    public function findByUserId(int $userId): UserProfile;

    public function save(UserProfile $profile): void;

    public function deleteByUserId(int $userId): void;
}
