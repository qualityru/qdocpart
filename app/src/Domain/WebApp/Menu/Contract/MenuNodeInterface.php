<?php

namespace App\Domain\WebApp\Menu\Contract;

/**
 * Узел древовидного меню произвольной вложенности. Позволяет обрабатывать любые
 * меню (в т.ч. будущий модуль меню) единообразно, независимо от глубины.
 *
 * Кнопки панели управления - частный случай дерева глубины 2:
 * ControlGroup - ветвь-заголовок (url = null, children = items),
 * ControlItem  - лист (есть url, детей нет).
 *
 * url = null - ветвь-заголовок (только группировка, доступ не проверяется,
 * видима лишь при наличии видимых потомков).
 */
interface MenuNodeInterface
{
    /**
     * Сырой URL (может содержать плейсхолдер <backend>). null - ветвь без ссылки.
     */
    public function getMenuUrl(): ?string;

    /**
     * URL с уже подставленной директорией админки. null - ветвь без ссылки.
     */
    public function getMenuResolvedUrl(): ?string;

    /**
     * «Показывать всегда» - в обход проверки доступа (обычно внешние ссылки).
     */
    public function isShowAnyway(): bool;

    /**
     * @return list<MenuNodeInterface>
     */
    public function getMenuChildren(): array;

    /**
     * Заменить детей (используется при обрезке недоступных узлов).
     *
     * @param list<MenuNodeInterface> $children
     */
    public function setMenuChildren(array $children): void;
}
