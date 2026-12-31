<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor\DTO;

use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Команда инициации / повторной отправки OTP 2FA.
 */
final readonly class InitiateTwoFactorCommand
{
    public function __construct(
        public WebPageArea $area,
        /** Не отправлять повторно, если OTP уже есть в session (GET /two-factor). */
        public bool $onlyIfCodeMissing = false,
        /** Явный resend пользователем — применяется rate limit. */
        public bool $isResend = false,
    ) {}
}
