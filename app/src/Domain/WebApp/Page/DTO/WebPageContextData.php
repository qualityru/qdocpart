<?php

namespace App\Domain\WebApp\Page\DTO;

use App\Domain\WebApp\Menu\Contract\MenuNodeInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Общие данные оболочки страницы (layout), одинаковые по смыслу на многих маршрутах.
 * Не путать с webPage.data — там только специфика конкретной страницы.
 */
final class WebPageContextData
{
    /**
     * @param array<string, list<MenuNodeInterface>> $menus меню оболочки, ключ - код меню
     *        (напр. admin_control_panel). Их может быть несколько (сайдбар, топбар и т.д.),
     *        шаблон берёт из списка нужное по коду и рендерит в нужном месте.
     */
    public function __construct(
        private WebPageArea $area,
        private bool $authenticated,
        private ?string $userDisplayName = null,
        private bool $hasAdminAccess = false,
        private ?int $cartItemsCount = null,
        private array $menus = [],
    ) {}

    public function getArea(): WebPageArea
    {
        return $this->area;
    }

    public function isAdminArea(): bool
    {
        return $this->area === WebPageArea::ADMIN;
    }

    public function isClientArea(): bool
    {
        return $this->area === WebPageArea::CLIENT;
    }

    public function isAuthenticated(): bool
    {
        return $this->authenticated;
    }

    public function isGuest(): bool
    {
        return !$this->authenticated;
    }

    public function getUserDisplayName(): ?string
    {
        return $this->userDisplayName;
    }

    public function hasAdminAccess(): bool
    {
        return $this->hasAdminAccess;
    }

    /**
     * Количество позиций в корзине. Актуально для клиентской части; в админке — null.
     */
    public function getCartItemsCount(): ?int
    {
        return $this->cartItemsCount;
    }

    /**
     * Все меню оболочки, проиндексированные по коду.
     *
     * @return array<string, list<MenuNodeInterface>>
     */
    public function getMenus(): array
    {
        return $this->menus;
    }

    /**
     * Конкретное меню по коду. Пустой список - если такого меню в контексте нет
     * (шаблон просто ничего не отрендерит).
     *
     * @return list<MenuNodeInterface>
     */
    public function getMenu(string $code): array
    {
        return $this->menus[$code] ?? [];
    }
}
