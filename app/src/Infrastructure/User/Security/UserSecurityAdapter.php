<?php

namespace App\Infrastructure\User\Security;

use App\Domain\User\Entity\User;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserSecurityAdapter implements UserInterface, PasswordAuthenticatedUserInterface
{
    public function __construct(
        private User $user,
        private bool $hasAdminAccess,
        private bool $twoFactorPending = false,
        /** Уровень DOCPART_2FA_ADMIN; входит в signature remember_me admin firewall. */
        private int $adminTwoFactorPolicyLevel = 0,
        /** Уровень DOCPART_2FA_CLIENT; входит в signature remember_me client firewall. */
        private int $clientTwoFactorPolicyLevel = 0,
    ) {}

    public function getUserIdentifier(): string
    {
        if ($this->user->getEmail()) {
            return $this->user->getEmail()->getValue();
        }

        return $this->user->getPhone();
    }

    public function getPassword(): string
    {
        return $this->user->getPassword();
    }

    public function getRoles(): array
    {
        $roles = ['ROLE_USER'];

        if ($this->hasAdminAccess) {
            if ($this->twoFactorPending) {
                $roles[] = 'ROLE_2FA_PENDING';
            } else {
                $roles[] = 'ROLE_ADMIN';
            }
        }

        return $roles;
    }

    public function isTwoFactorPending(): bool
    {
        return $this->twoFactorPending;
    }

    /** Для signature_properties remember_me admin: смена policy инвалидирует cookie. */
    public function getAdminTwoFactorPolicyLevel(): int
    {
        return $this->adminTwoFactorPolicyLevel;
    }

    /** Для signature_properties remember_me client: смена policy инвалидирует cookie. */
    public function getClientTwoFactorPolicyLevel(): int
    {
        return $this->clientTwoFactorPolicyLevel;
    }

    public function eraseCredentials(): void
    {
    }

    public function getDomainUser(): User
    {
        return $this->user;
    }
}
