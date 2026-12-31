<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor\DTO;

use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Команда проверки кода 2FA.
 */
final readonly class VerifyTwoFactorCommand
{
    public function __construct(
        public WebPageArea $area,
        public string $code,
    ) {}
}
