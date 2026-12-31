<?php

namespace App\Application\User\UserProfile;

use App\Domain\User\Entity\User;
use App\Domain\User\Model\StandardProfileField;
use App\Domain\User\Model\UserProfile;
use App\Domain\User\Repository\UserProfileRepositoryInterface;
use App\Domain\User\Repository\UserRepositoryInterface;

/**
 * Имя пользователя для приветствия и UI: name → email → phone.
 */
final class UserDisplayNameResolver
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private UserProfileRepositoryInterface $userProfileRepository,
    ) {}

    public function resolveByUserId(int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }

        $user = $this->userRepository->findById($userId);
        $profile = $this->userProfileRepository->findByUserId($userId);

        return $this->resolve($user, $profile);
    }

    public function resolve(User $user, UserProfile $profile): string
    {
        $name = trim((string) ($profile->getValue(StandardProfileField::NAME) ?? ''));
        if ($name !== '') {
            return $name;
        }

        $email = $this->resolveEmail($user);
        if ($email !== '') {
            return $email;
        }

        return trim($user->getPhone());
    }

    private function resolveEmail(User $user): string
    {
        $email = $user->getEmail();

        return trim($email->getValue());
    }
}
