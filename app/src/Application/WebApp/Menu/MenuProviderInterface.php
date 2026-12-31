<?php

namespace App\Application\WebApp\Menu;

use App\Domain\WebApp\Menu\Contract\MenuNodeInterface;

/**
 * Единый провайдер меню для админки и клиентской части: по коду меню берёт его
 * источник, фильтрует по доступу текущего актора и мемоизирует результат в рамках
 * запроса. Не зависит от зоны - зона определяется источником и URL узлов.
 */
interface MenuProviderInterface
{
    /**
     * @return list<MenuNodeInterface> корневые узлы, доступные текущему актору
     */
    public function getAccessibleMenu(string $menuCode): array;
}
