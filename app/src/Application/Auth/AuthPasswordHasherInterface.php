<?php

declare(strict_types=1);

namespace App\Application\Auth;

/**
 * Порт хеширования пароля при сбросе (legacy-совместимость).
 */
interface AuthPasswordHasherInterface
{
    public function hash(string $plainPassword): string;
}
