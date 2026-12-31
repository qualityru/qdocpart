<?php

declare(strict_types=1);

namespace App\Application\Auth;

/**
 * Константы политики восстановления пароля (совместимость с legacy).
 */
final class PasswordResetPolicy
{
    public const REQUEST_LOCK_SECONDS = 300;
    public const CODE_TTL_SECONDS = 1800;
    public const NOTIFICATION_CODE_EMAIL = 'forgot_password_by_email';
    public const NOTIFICATION_CODE_PHONE = 'forgot_password_by_phone';

    /** Генерирует 5-значный SMS-код (как legacy rand(10000, 99999)). */
    public static function generatePhoneCode(): string
    {
        return (string) random_int(10000, 99999);
    }
}
