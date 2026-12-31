<?php

namespace App\Infrastructure\User\Security;

use App\Application\User\Security\AdminPanelAccessCheckerInterface;
use App\Infrastructure\User\Security\UserSecurityAdapter as AppUser;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class AdminUserChecker implements UserCheckerInterface
{
    public function __construct(
        private AdminPanelAccessCheckerInterface $adminPanelAccessChecker,
    ) {}

    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof AppUser) {
            return;
        }

        if (!$user->getDomainUser()->isUnlocked()) {
            throw new CustomUserMessageAccountStatusException('User is locked');
        }
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if (!$user instanceof AppUser) {
            return;
        }

        if (!$this->adminPanelAccessChecker->hasAccess($user->getDomainUser()->getGroupIds())) {
            throw new CustomUserMessageAccountStatusException('Нет доступа в панель управления');
        }
    }
}
