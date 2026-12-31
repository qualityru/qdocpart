<?php

declare(strict_types=1);

namespace App\Application\WebApp\Api\RateLimit;

/** Имена атрибутов Request с данными rate limit API-ключа (Infrastructure → subscriber). */
final class ApiKeyRateLimitAttributes
{
    public const API_KEY_ID = '_api_key_id';

    public const RATE_LIMIT_PER_MINUTE = '_api_key_rate_limit_per_minute';

    public const RATE_LIMIT_PER_HOUR = '_api_key_rate_limit_per_hour';

    public const RATE_LIMIT_PER_DAY = '_api_key_rate_limit_per_day';

    public const RATE_LIMIT_PER_MONTH = '_api_key_rate_limit_per_month';

    private function __construct()
    {
    }
}
