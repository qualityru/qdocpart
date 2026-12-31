<?php

namespace App\Application\WebApp\Page\Security;

interface ContentAccessRepositoryInterface
{
    /**
     * Id групп, которым явно назначен доступ к материалу (content_access).
     * Вложенные в них группы здесь НЕ разворачиваются - это задача UserGroupRegistry.
     *
     * @return list<int>
     */
    public function findAllowedGroupIdsByContentId(int $contentId): array;

    /**
     * То же, но для списка материалов одним запросом (для хлебных крошек).
     *
     * @param list<int> $contentIds
     * @return array<int, list<int>> ключ - id материала, значение - список id групп
     */
    public function findAllowedGroupIdsByContentIds(array $contentIds): array;
}
