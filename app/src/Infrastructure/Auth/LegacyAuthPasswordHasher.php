<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Auth\AuthPasswordHasherInterface;
use App\Infrastructure\User\Security\LegacyPasswordHasher;

/**
 * Адаптер legacy-хешера пароля для Application/Auth.
 */
final class LegacyAuthPasswordHasher implements AuthPasswordHasherInterface
{
    public function __construct(
        private LegacyPasswordHasher $legacyPasswordHasher,
    ) {}

    public function hash(string $plainPassword): string
    {
        return $this->legacyPasswordHasher->hash($plainPassword);
    }
}
