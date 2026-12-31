<?php

declare(strict_types=1);

namespace App\Domain\User\Repository;

use App\Domain\User\Entity\ApiKey;

/**
 * Репозиторий API-ключей пользователей (аутентификация stateless API).
 */
interface ApiKeyRepositoryInterface
{
    /** Активный ключ по SHA-256 (hex) хешу; null — не найден или неактивен. */
    public function findActiveByKeyHash(string $keyHash): ?ApiKey;

    public function save(ApiKey $apiKey): void;
}
