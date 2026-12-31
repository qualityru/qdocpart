<?php

namespace App\Application\WebApp\AdminBanner;

/**
 * Порт Application: snapshot баннеров админки для текущего page-маршрута.
 */
interface AdminBannerSnapshotProviderInterface
{
    /**
     * @return array{items: list<array{code: string, sortOrder: int, contentHash: string, html: string}>}
     */
    public function getSnapshot(string $routeName): array;
}
