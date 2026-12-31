<?php

namespace App\Application\WebApp\Menu;

use App\Domain\WebApp\Menu\Contract\MenuNodeInterface;

/**
 * Одноразовая ссылка для проверки доступа через MenuAccessFilter.
 */
final class MenuLinkNode implements MenuNodeInterface
{
    public function __construct(
        private string $rawUrl,
        private string $resolvedUrl,
        private bool $showAnyway = false,
    ) {}

    public function getMenuUrl(): ?string
    {
        return $this->rawUrl;
    }

    public function getMenuResolvedUrl(): ?string
    {
        return $this->resolvedUrl;
    }

    public function isShowAnyway(): bool
    {
        return $this->showAnyway;
    }

    public function getMenuChildren(): array
    {
        return [];
    }

    public function setMenuChildren(array $children): void
    {
    }
}
