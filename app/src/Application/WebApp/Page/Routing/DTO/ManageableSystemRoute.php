<?php

namespace App\Application\WebApp\Page\Routing\DTO;

final class ManageableSystemRoute
{
    public function __construct(
        private string $name,
        private string $path,
        private string $labelKey,
        private string $categoryCode,
        private bool $selfLock = false,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getLabelKey(): string
    {
        return $this->labelKey;
    }

    public function getCategoryCode(): string
    {
        return $this->categoryCode;
    }

    public function isSelfLock(): bool
    {
        return $this->selfLock;
    }
}
