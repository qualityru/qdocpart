<?php

namespace App\Application\User\UserProfile;

use App\Application\Shared\TransactionManagerInterface;
use App\Domain\Shared\ValueObject\Email;
use App\Domain\User\Entity\User;
use App\Domain\User\Entity\UserProfileField;
use App\Domain\User\Model\UserProfile;
use App\Domain\User\Repository\UserProfileRepositoryInterface;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\Repository\UserTypeRepositoryInterface;

final class UserProfileService
{
    public function __construct(
        private UserProfileSchemaProviderInterface $schemaProvider,
        private UserProfileValidator $validator,
        private UserProfileRepositoryInterface $userProfileRepository,
        private UserRepositoryInterface $userRepository,
        private UserTypeRepositoryInterface $userTypeRepository,
        private TransactionManagerInterface $transactionManager,
    ) {}

    public function getProfileValues(int $userId): UserProfile
    {
        return $this->userProfileRepository->findByUserId($userId);
    }

    /**
     * @param array<string, string> $values
     */
    public function saveProfileValues(int $userId, int $userTypeId, array $values): void
    {
        $this->userTypeRepository->findById($userTypeId);

        $visibleFields = $this->schemaProvider->getFieldsForUserType($userTypeId);
        $this->validator->validate($userTypeId, $values, $visibleFields);

        [$mainValues, $profileValues] = $this->splitValues($userTypeId, $values, $visibleFields);

        $this->transactionManager->runInTransaction(function () use ($userId, $userTypeId, $mainValues, $profileValues): void {
            $user = $this->userRepository->findById($userId);
            $user->setType($userTypeId);

            if ($mainValues !== []) {
                $this->applyMainFields($user, $mainValues);
            }

            $this->userRepository->save($user);
            $this->userProfileRepository->save(new UserProfile($userId, $profileValues));
        });
    }

    /**
     * @param UserProfileField[] $visibleFields
     * @param array<string, string> $values
     *
     * @return array{0: array<string, string>, 1: array<string, string>}
     */
    private function splitValues(int $userTypeId, array $values, array $visibleFields): array
    {
        $mainValues = [];
        $profileValues = [];

        foreach ($visibleFields as $field) {
            $name = $field->getName();
            if (!array_key_exists($name, $values)) {
                continue;
            }

            $value = $values[$name];
            if ($field->isMain()) {
                $mainValues[$name] = $value;
            } else {
                $profileValues[$name] = $value;
            }
        }

        return [$mainValues, $profileValues];
    }

    /**
     * @param array<string, string> $mainValues
     */
    private function applyMainFields(User $user, array $mainValues): void
    {
        foreach ($mainValues as $name => $value) {
            match ($name) {
                'email' => $user->setEmail(new Email($value)),
                'phone' => $user->setPhone($value),
                'password' => $user->setPassword($value),
                default => null,
            };
        }
    }
}
