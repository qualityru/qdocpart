<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Api\RateLimit;

use App\Application\WebApp\Api\RateLimit\ApiKeyRateLimitDecision;
use App\Application\WebApp\Api\RateLimit\ApiKeyRateLimitGateInterface;
use App\Application\WebApp\Api\RateLimit\ApiKeyRateLimitPolicy;
use App\Application\WebApp\Api\RateLimit\ApiKeyRateLimitWindow;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Rate limit API-ключей: fixed window мин/час/сутки + календарный месяц (timezone сайта), счётчики в cache pool.
 */
final class CacheApiKeyRateLimitGate implements ApiKeyRateLimitGateInterface
{
    private readonly DateTimeZone $siteTimezone;

    public function __construct(
        private CacheItemPoolInterface $apiRateLimitCache,
        string $siteTimezone,
    ) {
        $this->siteTimezone = new DateTimeZone($siteTimezone);
    }

    public function consume(int $apiKeyId, ApiKeyRateLimitPolicy $policy): ApiKeyRateLimitDecision
    {
        if (!$policy->hasAnyLimit()) {
            return ApiKeyRateLimitDecision::unlimited();
        }

        $fixedWindows = [
            [ApiKeyRateLimitWindow::Minute, $policy->getPerMinute(), 60, 90],
            [ApiKeyRateLimitWindow::Hour, $policy->getPerHour(), 3600, 3660],
            [ApiKeyRateLimitWindow::Day, $policy->getPerDay(), 86400, 90000],
        ];

        $tightestRemaining = null;
        $tightestLimit = 0;
        $tightestWindow = ApiKeyRateLimitWindow::Minute;

        foreach ($fixedWindows as [$window, $limit, $periodSeconds, $cacheTtl]) {
            if ($limit <= 0) {
                continue;
            }

            $windowResult = $this->consumeFixedWindow($apiKeyId, $window, $limit, $periodSeconds, $cacheTtl);
            if (!$windowResult['accepted']) {
                return ApiKeyRateLimitDecision::rejected(
                    $windowResult['retryAfter'],
                    $limit,
                    $window,
                );
            }

            if ($tightestRemaining === null || $windowResult['remaining'] < $tightestRemaining) {
                $tightestRemaining = $windowResult['remaining'];
                $tightestLimit = $limit;
                $tightestWindow = $window;
            }
        }

        $monthLimit = $policy->getPerMonth();
        if ($monthLimit > 0) {
            $monthResult = $this->consumeCalendarMonthWindow($apiKeyId, $monthLimit);
            if (!$monthResult['accepted']) {
                return ApiKeyRateLimitDecision::rejected(
                    $monthResult['retryAfter'],
                    $monthLimit,
                    ApiKeyRateLimitWindow::Month,
                );
            }

            if ($tightestRemaining === null || $monthResult['remaining'] < $tightestRemaining) {
                $tightestRemaining = $monthResult['remaining'];
                $tightestLimit = $monthLimit;
                $tightestWindow = ApiKeyRateLimitWindow::Month;
            }
        }

        return ApiKeyRateLimitDecision::accepted(
            $tightestRemaining ?? 0,
            $tightestLimit,
            $tightestWindow,
        );
    }

    /**
     * @return array{accepted: bool, remaining: int, retryAfter: int}
     */
    private function consumeFixedWindow(
        int $apiKeyId,
        ApiKeyRateLimitWindow $window,
        int $limit,
        int $periodSeconds,
        int $cacheTtl,
    ): array {
        $windowId = (int) floor(time() / $periodSeconds);
        $cacheKey = sprintf('docpart_api_rl.%d.%s.%d', $apiKeyId, $window->value, $windowId);

        $item = $this->apiRateLimitCache->getItem($cacheKey);
        $count = $item->isHit() ? (int) $item->get() : 0;

        if ($count >= $limit) {
            $retryAfter = $periodSeconds - (time() % $periodSeconds);

            return [
                'accepted' => false,
                'remaining' => 0,
                'retryAfter' => max(1, $retryAfter),
            ];
        }

        $item->set($count + 1);
        $item->expiresAfter($cacheTtl);
        $this->apiRateLimitCache->save($item);

        return [
            'accepted' => true,
            'remaining' => $limit - $count - 1,
            'retryAfter' => 0,
        ];
    }

    /**
     * Календарный месяц (timezone сайта): окно YYYYMM, сброс 1-го числа в 00:00.
     *
     * @return array{accepted: bool, remaining: int, retryAfter: int}
     */
    private function consumeCalendarMonthWindow(int $apiKeyId, int $limit): array
    {
        $now = new DateTimeImmutable('now', $this->siteTimezone);
        $windowId = (int) $now->format('Ym');
        $cacheKey = sprintf('docpart_api_rl.%d.%s.%d', $apiKeyId, ApiKeyRateLimitWindow::Month->value, $windowId);

        $nextMonthStart = $now->modify('first day of next month')->setTime(0, 0);
        $retryAfter = max(1, $nextMonthStart->getTimestamp() - time());
        $cacheTtl = $retryAfter + 3600;

        $item = $this->apiRateLimitCache->getItem($cacheKey);
        $count = $item->isHit() ? (int) $item->get() : 0;

        if ($count >= $limit) {
            return [
                'accepted' => false,
                'remaining' => 0,
                'retryAfter' => $retryAfter,
            ];
        }

        $item->set($count + 1);
        $item->expiresAfter($cacheTtl);
        $this->apiRateLimitCache->save($item);

        return [
            'accepted' => true,
            'remaining' => $limit - $count - 1,
            'retryAfter' => 0,
        ];
    }
}
