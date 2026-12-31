<?php

namespace App\Application\User\UserGroup;

interface UserGroupRegistryInterface
{
    /**
     * Вернуть id группы и id всех вложенных в нее групп (включая саму группу).
     *
     * @return list<int>
     */
    public function getSelfAndDescendantIds(int $groupId): array;

    /**
     * Есть ли среди $groupIds хотя бы один, который попадает в поддеревья
     * с корнями $rootGroupIds (каждый корень расширяется своими вложенными группами).
     *
     * @param list<int> $groupIds
     * @param list<int> $rootGroupIds
     */
    public function anyInSubtrees(array $groupIds, array $rootGroupIds): bool;

    /**
     * Группа для гостей (for_guests). Одна группа.
     */
    public function getForGuestsGroupId(): ?int;

    /**
     * Группа для самостоятельно зарегистрировавшихся пользователей (for_registrated). Одна группа.
     */
    public function getForRegistratedGroupId(): ?int;

    /**
     * Корневая группа админки (for_backend). Одна группа.
     * Вложенные в нее группы тоже имеют доступ к админке, но здесь возвращается именно корневая.
     */
    public function getForAdminRootGroupId(): ?int;

    /**
     * Группы с доступом к технической информации (for_percentage). Несколько групп.
     *
     * @return list<int>
     */
    public function getForPercentageGroupIds(): array;

    /**
     * Сбросить закешированный реестр (вызывается при изменении конфигурации групп).
     */
    public function invalidate(): void;
}
