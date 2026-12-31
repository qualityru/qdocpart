<?php

declare(strict_types=1);

namespace App\Application\WebApp\Api\RateLimit;

/** Порт: учёт запроса API-ключа и проверка лимитов по окнам. */
interface ApiKeyRateLimitGateInterface
{
    public function consume(int $apiKeyId, ApiKeyRateLimitPolicy $policy): ApiKeyRateLimitDecision;
}
