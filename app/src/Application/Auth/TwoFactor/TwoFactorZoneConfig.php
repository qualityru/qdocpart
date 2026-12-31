<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Уровни policy 2FA по зоне из ENV (DOCPART_2FA_ADMIN / DOCPART_2FA_CLIENT).
 */
final class TwoFactorZoneConfig
{
    public function __construct(
        private int $adminLevel,
        private int $clientLevel,
    ) {}

    public function getLevel(WebPageArea $area): int
    {
        return match ($area) {
            WebPageArea::ADMIN => $this->adminLevel,
            WebPageArea::CLIENT => $this->clientLevel,
        };
    }
}
