<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Application\User\Security\AdminPanelAccessCheckerInterface;
use App\Domain\User\Entity\User;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Проверка, может ли пользователь запросить сброс пароля в данной зоне сайта.
 */
final class PasswordResetAccessPolicy
{
    public function __construct(
        private AdminPanelAccessCheckerInterface $adminPanelAccessChecker,
    ) {}

    public function canRequestPasswordReset(WebPageArea $area, User $user): bool
    {
        return match ($area) {
            WebPageArea::ADMIN => $this->adminPanelAccessChecker->hasAccess($user->getGroupIds()),
            WebPageArea::CLIENT => true,
        };
    }
}
