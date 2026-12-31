<?php

namespace App\Application\WebApp\Menu\Source;

use App\Application\WebApp\Menu\MenuCode;
use App\Domain\WebApp\Menu\Repository\ControlGroupRepositoryInterface;

/**
 * Источник меню админки из таблиц control_groups / control_items.
 * Дерево глубины 2: группы - ветви-заголовки, кнопки - листья.
 */
final class ControlPanelMenuSource implements MenuSourceInterface
{
    public function __construct(
        private ControlGroupRepositoryInterface $controlGroupRepository,
    ) {}

    public function getCode(): string
    {
        return MenuCode::AdminControlPanel->value;
    }

    public function load(): array
    {
        return array_values($this->controlGroupRepository->findAll());
    }
}
