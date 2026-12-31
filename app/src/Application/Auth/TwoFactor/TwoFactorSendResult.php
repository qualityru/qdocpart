<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

/**
 * Результат отправки кода провайдером 2FA.
 */
final readonly class TwoFactorSendResult
{
    public function __construct(
        public bool $sent,
        public string $flashMessageKey,
        public string $flashType = 'danger',
    ) {}

    public static function success(string $messageKey): self
    {
        return new self(true, $messageKey, 'success');
    }

    public static function failure(string $messageKey): self
    {
        return new self(false, $messageKey, 'danger');
    }
}
