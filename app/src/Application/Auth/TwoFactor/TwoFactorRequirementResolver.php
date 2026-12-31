<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

use App\Domain\User\Entity\User;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Определяет, требуется ли 2FA пользователю в зоне (ENV policy; users_options — позже).
 */
final class TwoFactorRequirementResolver
{
    public function __construct(
        private TwoFactorZoneConfig $zoneConfig,
    ) {}

    public function isRequired(WebPageArea $area, User $user): bool
    {
        return match ($this->zoneConfig->getLevel($area)) {
            2, 3 => true,
            default => false,
        };
    }
}
