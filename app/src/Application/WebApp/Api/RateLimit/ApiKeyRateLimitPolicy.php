<?php

declare(strict_types=1);

namespace App\Application\WebApp\Api\RateLimit;

/**
 * Разрешённые лимиты API-ключа после подстановки default (0 — окно отключено).
 */
final class ApiKeyRateLimitPolicy
{
    public function __construct(
        private int $perMinute,
        private int $perHour,
        private int $perDay,
        private int $perMonth,
    ) {}

    /** 0 — без лимита для этого окна. */
    public function getPerMinute(): int
    {
        return $this->perMinute;
    }

    public function getPerHour(): int
    {
        return $this->perHour;
    }

    public function getPerDay(): int
    {
        return $this->perDay;
    }

    /** Календарный месяц (timezone сайта). */
    public function getPerMonth(): int
    {
        return $this->perMonth;
    }

    public function hasAnyLimit(): bool
    {
        return $this->perMinute > 0
            || $this->perHour > 0
            || $this->perDay > 0
            || $this->perMonth > 0;
    }
}
