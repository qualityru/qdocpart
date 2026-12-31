<?php

namespace App\Infrastructure\WebApp\Topbar\Cache;

use App\Application\WebApp\Topbar\Cache\TopbarSnapshotCacheInterface;
use Symfony\Contracts\Cache\CacheInterface;

final class SymfonyTopbarSnapshotCache implements TopbarSnapshotCacheInterface
{
    public function __construct(
        private CacheInterface $cache,
    ) {}

    public function get(string $key, callable $callback, int $ttlSeconds): mixed
    {
        return $this->cache->get($key, function ($item) use ($callback, $ttlSeconds) {
            $item->expiresAfter($ttlSeconds);

            return $callback();
        });
    }
}
