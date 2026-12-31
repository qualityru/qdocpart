<?php

namespace App\Domain\WebApp\Page\DTO;

use App\Domain\WebApp\Page\Enum\BreadcrumbStatus;

/**
 * Одно звено хлебных крошек.
 * url === null - активное (текущее) звено, ссылкой не оформляется.
 * label - подпись: для content-звеньев это content.value (данные, без |trans),
 * для служебных (403/404) - ключ перевода.
 */
final class BreadcrumbItem
{
    public function __construct(
        private string $label,
        private ?string $url = null,
        private BreadcrumbStatus $status = BreadcrumbStatus::Normal,
    ) {}

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function getStatus(): BreadcrumbStatus
    {
        return $this->status;
    }

    public function isActive(): bool
    {
        return $this->url === null;
    }
}
