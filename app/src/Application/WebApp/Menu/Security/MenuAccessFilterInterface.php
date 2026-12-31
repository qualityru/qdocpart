<?php

namespace App\Application\WebApp\Menu\Security;

use App\Domain\WebApp\Menu\Contract\MenuNodeInterface;

interface MenuAccessFilterInterface
{
    /**
     * Оставить в дереве меню только доступные текущему актору узлы.
     * Ветви без видимых потомков отбрасываются (рекурсивно, на любой глубине).
     *
     * @param list<MenuNodeInterface> $nodes корневые узлы
     * @return list<MenuNodeInterface>
     */
    public function filter(array $nodes): array;
}
