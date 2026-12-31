<?php

namespace App\Application\WebApp\Page\Http;

use App\Domain\WebApp\Page\Enum\WebPageArea;

interface WebPageAreaResolverInterface
{
    public function resolveFromPath(string $path): WebPageArea;

    /** PathInfo или URL-путь начинается с префикса админки (`/backend`, …). */
    public function isAdminPath(string $path): bool;

    /** Нормализованный префикс админки с ведущим `/` или пустая строка, если каталог не задан. */
    public function adminPathPrefix(): string;
}
