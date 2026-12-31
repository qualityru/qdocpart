<?php

declare(strict_types=1);

namespace App\Application\WebApp\Api\RateLimit;

/** Окно rate limit API-ключа. */
enum ApiKeyRateLimitWindow: string
{
    case Minute = 'minute';
    case Hour = 'hour';
    case Day = 'day';
    /** Календарный месяц (timezone сайта). */
    case Month = 'month';
}
