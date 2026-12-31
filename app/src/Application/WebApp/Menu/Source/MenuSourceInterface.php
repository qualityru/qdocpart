<?php

namespace App\Application\WebApp\Menu\Source;

use App\Domain\WebApp\Menu\Contract\MenuNodeInterface;

/**
 * Источник дерева меню. Скрывает, откуда берётся конкретное меню (control_groups,
 * будущий модуль меню, content и т.д.), отдавая единый контракт узлов. Выбирается
 * по коду - так один провайдер и один фильтр обслуживают меню и админки, и клиента.
 */
interface MenuSourceInterface
{
    /**
     * Уникальный код меню (см. MenuCode для встроенных).
     */
    public function getCode(): string;

    /**
     * Корневые узлы дерева меню (без фильтрации по доступу).
     *
     * @return list<MenuNodeInterface>
     */
    public function load(): array;
}
