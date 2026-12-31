<?php

declare(strict_types=1);

namespace App\Application\Auth;

/**
 * Feature flag: Symfony client auth вместо legacy (по умолчанию выключен).
 */
final class ClientAuthFeature
{
    public function __construct(
        private bool $symfonyEnabled,
    ) {}

    /** true — client auth-страницы работают через Symfony handlers; false — режим задела (legacy). */
    public function isSymfonyEnabled(): bool
    {
        return $this->symfonyEnabled;
    }
}
