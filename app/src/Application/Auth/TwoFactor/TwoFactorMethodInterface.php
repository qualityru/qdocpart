<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

/**
 * Контракт способа двухфакторной аутентификации (email_code, sms_code, totp, …).
 */
interface TwoFactorMethodInterface
{
    /** Стабильный код метода: email_code, sms_code, … */
    public function getCode(): string;

    /** Доступен ли метод для пользователя и зоны. */
    public function isAvailable(TwoFactorContext $context): bool;

    /** Отправляет OTP / запускает flow. */
    public function sendCode(TwoFactorContext $context, string $plainCode): TwoFactorSendResult;
}
