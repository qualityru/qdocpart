<?php

namespace App\Application\WebApp\Page\DTO;

/**
 * Сведения о системном маршруте, нужные для построения хлебных крошек:
 * нормализованный путь (ведущий слэш, без хвостового) и подпись звена.
 */
final class SystemRouteInfo
{
    public function __construct(
        private string $name,
        private string $path,
        private string $label,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getLabel(): string
    {
        return $this->label;
    }
}
