<?php

declare(strict_types=1);

namespace App\Infrastructure\User\Security;

use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;

/**
 * Обновляет Security Token после смены 2FA-состояния в session (без повторного login / LoginSuccessEvent).
 */
final class AuthenticatedUserTokenRefresher
{
    public function __construct(
        private UserProviderInterface $userProvider,
        private TokenStorageInterface $tokenStorage,
    ) {}

    public function refresh(UserSecurityAdapter $user, string $firewallName): void
    {
        $refreshed = $this->userProvider->refreshUser($user);
        if (!$refreshed instanceof UserSecurityAdapter) {
            return;
        }

        $this->tokenStorage->setToken(new PostAuthenticationToken(
            $refreshed,
            $firewallName,
            $refreshed->getRoles(),
        ));
    }
}
