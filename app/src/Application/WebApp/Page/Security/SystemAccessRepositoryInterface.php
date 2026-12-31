<?php

namespace App\Application\WebApp\Page\Security;

interface SystemAccessRepositoryInterface
{
    /**
     * Id групп, которым явно назначен доступ к системному маршруту (system_access).
     * Вложенные в них группы здесь НЕ разворачиваются - это задача UserGroupRegistry.
     *
     * @return list<int>
     */
    public function findAllowedGroupIdsByRouteName(string $routeName): array;

    /**
     * То же, но для списка маршрутов одним запросом (для фильтрации меню без N+1).
     *
     * @param list<string> $routeNames
     * @return array<string, list<int>> ключ - имя маршрута, значение - список id групп
     */
    public function findAllowedGroupIdsByRouteNames(array $routeNames): array;

    /**
     * Полностью заменить явные группы доступа для указанных маршрутов.
     *
     * @param array<string, list<int>> $accessByRoute
     */
    public function replaceAllowedGroupIdsByRouteNames(array $accessByRoute): void;
}
