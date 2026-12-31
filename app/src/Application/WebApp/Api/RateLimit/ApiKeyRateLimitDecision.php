<?php

declare(strict_types=1);

namespace App\Application\WebApp\Api\RateLimit;

/** Результат проверки rate limit для одного API-запроса. */
final class ApiKeyRateLimitDecision
{
    private function __construct(
        private bool $accepted,
        private int $remaining,
        private int $limit,
        private ApiKeyRateLimitWindow $window,
        private int $retryAfter,
    ) {}

    public static function unlimited(): self
    {
        return new self(
            accepted: true,
            remaining: PHP_INT_MAX,
            limit: 0,
            window: ApiKeyRateLimitWindow::Minute,
            retryAfter: 0,
        );
    }

    public static function accepted(int $remaining, int $limit, ApiKeyRateLimitWindow $window): self
    {
        return new self(
            accepted: true,
            remaining: $remaining,
            limit: $limit,
            window: $window,
            retryAfter: 0,
        );
    }

    public static function rejected(int $retryAfter, int $limit, ApiKeyRateLimitWindow $window): self
    {
        return new self(
            accepted: false,
            remaining: 0,
            limit: $limit,
            window: $window,
            retryAfter: $retryAfter,
        );
    }

    public function isAccepted(): bool
    {
        return $this->accepted;
    }

    public function getRemaining(): int
    {
        return $this->remaining;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    public function getWindow(): ApiKeyRateLimitWindow
    {
        return $this->window;
    }

    public function getRetryAfter(): int
    {
        return $this->retryAfter;
    }
}
