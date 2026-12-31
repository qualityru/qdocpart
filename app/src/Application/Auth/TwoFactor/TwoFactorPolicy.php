<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

/**
 * Константы политики OTP для двухфакторной аутентификации (совместимость с legacy plugin).
 */
final class TwoFactorPolicy
{
    public const CODE_LENGTH = 6;
    public const CODE_TTL_SECONDS = 900;
    public const MAX_ATTEMPTS = 3;
    public const RESEND_LOCK_SECONDS = 300;

    /** Генерирует 6-значный код (как legacy rand(100000, 999999)). */
    public static function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), self::CODE_LENGTH, '0', STR_PAD_LEFT);
    }
}
