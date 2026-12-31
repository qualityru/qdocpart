<?php

namespace App\Application\WebApp\Page\Http;

use App\Domain\WebApp\Page\Enum\WebPageArea;

final class WebPageAreaResolver implements WebPageAreaResolverInterface
{
    public function __construct(
        private string $docpartAdminDir,
    ) {}

    public function resolveFromPath(string $path): WebPageArea
    {
        $url = ltrim($path, '/');
        if ($url === '') {
            return WebPageArea::CLIENT;
        }

        if ($url === $this->docpartAdminDir || str_starts_with($url, $this->docpartAdminDir . '/')) {
            return WebPageArea::ADMIN;
        }

        return WebPageArea::CLIENT;
    }

    public function isAdminPath(string $path): bool
    {
        return $this->resolveFromPath($path) === WebPageArea::ADMIN;
    }

    public function adminPathPrefix(): string
    {
        $dir = trim($this->docpartAdminDir, '/');
        if ($dir === '') {
            return '';
        }

        return '/'.$dir;
    }
}
