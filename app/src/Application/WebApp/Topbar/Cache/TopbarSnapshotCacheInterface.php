<?php

namespace App\Application\WebApp\Topbar\Cache;

interface TopbarSnapshotCacheInterface
{
    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function get(string $key, callable $callback, int $ttlSeconds): mixed;
}
