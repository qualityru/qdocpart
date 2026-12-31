<?php

namespace App\Infrastructure\WebApp\AdminBanner;

use App\Application\WebApp\AdminBanner\AdminBannerSnapshotProviderInterface;
use Doctrine\DBAL\Connection;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

final class AdminBannerService implements AdminBannerSnapshotProviderInterface
{
    private const CACHE_TTL_SECONDS = 86400;
    private const CACHE_KEY_PREFIX = 'admin_banner_content_v2_';

    private readonly HtmlSanitizerInterface $sanitizer;

    /** @param list<array<string, mixed>> $items */
    public function __construct(
        private string $intaskServer,
        private array $items,
        private HttpClientInterface $httpClient,
        private CacheInterface $cache,
        private Connection $connection,
    ) {
        $config = (new HtmlSanitizerConfig())
            ->allowStaticElements()
            ->allowAttribute('style', '*')
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->withMaxInputLength(500_000);

        $this->sanitizer = new HtmlSanitizer($config);
    }

    /**
     * @return array{items: list<array{code: string, sortOrder: int, contentHash: string, html: string}>}
     */
    public function getSnapshot(string $routeName): array
    {
        if ($routeName === '') {
            return ['items' => []];
        }

        $installTimestamp = $this->getInstallTimestamp();
        $items = [];

        foreach ($this->items as $banner) {
            if (!$this->isBannerVisible($banner, $routeName, $installTimestamp)) {
                continue;
            }

            $html = $this->getBannerHtml($banner);
            if ($html === '') {
                continue;
            }

            $items[] = [
                'code' => (string) $banner['code'],
                'sortOrder' => (int) $banner['sort_order'],
                'contentHash' => md5($html),
                'html' => $html,
            ];
        }

        usort($items, static fn (array $a, array $b): int => $a['sortOrder'] <=> $b['sortOrder']);

        return ['items' => $items];
    }

    /**
     * @param array<string, mixed> $banner
     */
    private function isBannerVisible(array $banner, string $routeName, ?int $installTimestamp): bool
    {
        if (!(bool) ($banner['enabled'] ?? false)) {
            return false;
        }

        if (!$this->matchesRoute($banner, $routeName)) {
            return false;
        }

        $delayDays = (int) ($banner['show_after_install_days'] ?? 0);
        if ($delayDays <= 0) {
            return true;
        }

        if ($installTimestamp === null) {
            return false;
        }

        return time() >= $installTimestamp + ($delayDays * 86400);
    }

    /**
     * @param array<string, mixed> $banner
     */
    private function matchesRoute(array $banner, string $routeName): bool
    {
        $routes = $banner['routes'] ?? [];
        if (!is_array($routes)) {
            return false;
        }

        if (in_array('*', $routes, true)) {
            return true;
        }

        return in_array($routeName, $routes, true);
    }

    /**
     * @param array<string, mixed> $banner
     */
    private function getBannerHtml(array $banner): string
    {
        $sourceUrl = $this->buildSourceUrl((string) $banner['source_path']);
        $cacheKey = self::CACHE_KEY_PREFIX . $banner['code'];

        try {
            return $this->cache->get($cacheKey, function ($item) use ($sourceUrl): string {
                $item->expiresAfter(self::CACHE_TTL_SECONDS);

                $html = $this->fetchAndSanitize($sourceUrl);
                if ($html === '') {
                    throw new AdminBannerEmptyContentException();
                }

                return $html;
            });
        } catch (AdminBannerEmptyContentException) {
            return '';
        }
    }

    private function buildSourceUrl(string $sourcePath): string
    {
        return rtrim($this->intaskServer, '/') . '/' . ltrim($sourcePath, '/');
    }

    private function fetchAndSanitize(string $sourceUrl): string
    {
        try {
            $response = $this->httpClient->request('GET', $sourceUrl, ['timeout' => 10]);
            if ($response->getStatusCode() !== 200) {
                return '';
            }

            $rawHtml = trim($response->getContent(false));
            if ($rawHtml === '') {
                return '';
            }

            return trim($this->sanitizeBannerHtml($rawHtml));
        } catch (Throwable) {
            return '';
        }
    }

    private function sanitizeBannerHtml(string $rawHtml): string
    {
        preg_match_all('/<style\b[^>]*>.*?<\/style>/is', $rawHtml, $matches);
        $styleBlocks = $matches[0] ?? [];

        $htmlWithoutStyles = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $rawHtml) ?? $rawHtml;

        $sanitizedStyles = '';
        foreach ($styleBlocks as $styleBlock) {
            $sanitizedStyles .= $this->sanitizer->sanitizeFor('head', $styleBlock);
        }

        return $sanitizedStyles . $this->sanitizer->sanitize($htmlWithoutStyles);
    }

    private function getInstallTimestamp(): ?int
    {
        $time = $this->connection->fetchOne(
            'SELECT `time` FROM `version_control` ORDER BY `id` DESC LIMIT 1',
        );

        return $time === false ? null : (int) $time;
    }
}
