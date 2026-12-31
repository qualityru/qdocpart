<?php

namespace App\Infrastructure\User\UserProfile;

use App\Application\User\UserProfile\UserProfileSchemaProviderInterface;
use App\Domain\User\Entity\UserProfileField;
use App\Domain\User\Entity\UserType;
use App\Domain\User\Exception\UserTypeNotFoundException;
use App\Domain\User\Repository\UserProfileFieldRepositoryInterface;
use App\Domain\User\Repository\UserTypeRepositoryInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

final class CachedUserProfileSchemaProvider implements UserProfileSchemaProviderInterface
{
    private const CACHE_KEY = 'docpart.user_profile.schema.v1';

    private const KEY_USER_TYPES = 'userTypes';
    private const KEY_FIELDS = 'fields';

    /**
     * @var array<string, mixed>|null
     */
    private ?array $snapshot = null;

    public function __construct(
        private UserTypeRepositoryInterface $userTypeRepository,
        private UserProfileFieldRepositoryInterface $userProfileFieldRepository,
        private CacheInterface $cache,
    ) {}

    public function getUserTypes(): array
    {
        return $this->loadSnapshot()[self::KEY_USER_TYPES];
    }

    public function getUserType(int $id): UserType
    {
        foreach ($this->getUserTypes() as $userType) {
            if ($userType->getId() === $id) {
                return $userType;
            }
        }

        throw new UserTypeNotFoundException($id);
    }

    public function getAllFields(): array
    {
        return $this->loadSnapshot()[self::KEY_FIELDS];
    }

    public function getFieldsForUserType(int $userTypeId): array
    {
        return array_values(array_filter(
            $this->getAllFields(),
            static fn (UserProfileField $field): bool => $field->isVisibleFor($userTypeId),
        ));
    }

    public function getAdditionalFieldsForUserType(int $userTypeId): array
    {
        return array_values(array_filter(
            $this->getFieldsForUserType($userTypeId),
            static fn (UserProfileField $field): bool => !$field->isMain(),
        ));
    }

    public function invalidate(): void
    {
        $this->snapshot = null;
        $this->cache->delete(self::CACHE_KEY);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadSnapshot(): array
    {
        if ($this->snapshot !== null) {
            return $this->snapshot;
        }

        return $this->snapshot = $this->hydrateSnapshot(
            $this->cache->get(
                self::CACHE_KEY,
                function (ItemInterface $item): array {
                    $item->expiresAfter(3600);

                    return $this->buildSnapshot(
                        $this->userTypeRepository->findAll(),
                        $this->userProfileFieldRepository->findAll(),
                    );
                }
            )
        );
    }

    /**
     * @param UserType[] $userTypes
     * @param UserProfileField[] $fields
     *
     * @return array<string, mixed>
     */
    private function buildSnapshot(array $userTypes, array $fields): array
    {
        return [
            self::KEY_USER_TYPES => array_map(
                static fn (UserType $userType): array => [
                    'id' => $userType->getId(),
                    'caption' => $userType->getCaption(),
                    'order' => $userType->getOrder(),
                ],
                $userTypes,
            ),
            self::KEY_FIELDS => array_map(
                static fn (UserProfileField $field): array => [
                    'id' => $field->getId(),
                    'mainFlag' => $field->isMain(),
                    'name' => $field->getName(),
                    'caption' => $field->getCaption(),
                    'showFor' => $field->getShowFor(),
                    'requiredFor' => $field->getRequiredFor(),
                    'maxlen' => $field->getMaxlen(),
                    'regexp' => $field->getRegexp(),
                    'widgetType' => $field->getWidgetType(),
                    'widgetOptions' => $field->getWidgetOptions(),
                    'example' => $field->getExample(),
                    'order' => $field->getOrder(),
                    'toFilter' => $field->isToFilter(),
                    'toUsersTable' => $field->isToUsersTable(),
                ],
                $fields,
            ),
        ];
    }

    /**
     * @param array<string, mixed> $cached
     *
     * @return array<string, mixed>
     */
    private function hydrateSnapshot(array $cached): array
    {
        $userTypes = [];
        foreach ($cached[self::KEY_USER_TYPES] as $row) {
            $userTypes[] = (new UserType())
                ->setId($row['id'])
                ->setCaption($row['caption'])
                ->setOrder($row['order']);
        }

        $fields = [];
        foreach ($cached[self::KEY_FIELDS] as $row) {
            $fields[] = (new UserProfileField())
                ->setId($row['id'])
                ->setMainFlag($row['mainFlag'])
                ->setName($row['name'])
                ->setCaption($row['caption'])
                ->setShowFor($row['showFor'])
                ->setRequiredFor($row['requiredFor'])
                ->setMaxlen($row['maxlen'])
                ->setRegexp($row['regexp'])
                ->setWidgetType($row['widgetType'])
                ->setWidgetOptions($row['widgetOptions'])
                ->setExample($row['example'])
                ->setOrder($row['order'])
                ->setToFilter($row['toFilter'])
                ->setToUsersTable($row['toUsersTable']);
        }

        return [
            self::KEY_USER_TYPES => $userTypes,
            self::KEY_FIELDS => $fields,
        ];
    }
}
