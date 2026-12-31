<?php

declare(strict_types=1);

namespace App\Domain\User\Entity;

/**
 * API-ключ пользователя для stateless-доступа к /api/v1/* (hash хранится в БД, plain — только при выдаче).
 */
class ApiKey
{
    private int $id;
    private int $userId;
    private string $keyHash;
    private string $keyPrefix;
    private ?string $ip = null;
    private bool $active = true;
    /** NULL — default; 0 — без лимита; N — запросов/мин на ключ. */
    private ?int $rateLimitPerMinute = null;
    /** NULL — default; 0 — без лимита; N — запросов/час на ключ. */
    private ?int $rateLimitPerHour = null;
    /** NULL — default; 0 — без лимита; N — запросов/сутки на ключ. */
    private ?int $rateLimitPerDay = null;
    /** NULL — default; 0 — без лимита; N — запросов/календарный месяц (timezone сайта) на ключ. */
    private ?int $rateLimitPerMonth = null;
    /** Unix timestamp (UTC) времени создания ключа. */
    private int $createdAt;

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getKeyHash(): string
    {
        return $this->keyHash;
    }

    public function getKeyPrefix(): string
    {
        return $this->keyPrefix;
    }

    /** NULL — любой IP; иначе конкретный IP или CIDR. */
    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function getCreatedAt(): int
    {
        return $this->createdAt;
    }

    /** NULL — default; 0 — без лимита. */
    public function getRateLimitPerMinute(): ?int
    {
        return $this->rateLimitPerMinute;
    }

    public function getRateLimitPerHour(): ?int
    {
        return $this->rateLimitPerHour;
    }

    public function getRateLimitPerDay(): ?int
    {
        return $this->rateLimitPerDay;
    }

    public function getRateLimitPerMonth(): ?int
    {
        return $this->rateLimitPerMonth;
    }

    public function setUserId(int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function setKeyHash(string $keyHash): self
    {
        $this->keyHash = $keyHash;

        return $this;
    }

    public function setKeyPrefix(string $keyPrefix): self
    {
        $this->keyPrefix = $keyPrefix;

        return $this;
    }

    public function setIp(?string $ip): self
    {
        $this->ip = $ip;

        return $this;
    }

    public function setActive(bool $active): self
    {
        $this->active = $active;

        return $this;
    }

    public function setCreatedAt(int $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function setRateLimitPerMinute(?int $rateLimitPerMinute): self
    {
        $this->rateLimitPerMinute = $rateLimitPerMinute;

        return $this;
    }

    public function setRateLimitPerHour(?int $rateLimitPerHour): self
    {
        $this->rateLimitPerHour = $rateLimitPerHour;

        return $this;
    }

    public function setRateLimitPerDay(?int $rateLimitPerDay): self
    {
        $this->rateLimitPerDay = $rateLimitPerDay;

        return $this;
    }

    public function setRateLimitPerMonth(?int $rateLimitPerMonth): self
    {
        $this->rateLimitPerMonth = $rateLimitPerMonth;

        return $this;
    }
}
