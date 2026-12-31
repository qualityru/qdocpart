<?php

namespace App\Infrastructure\User\Security;

use App\Application\User\Security\CurrentActor;
use App\Application\User\Security\CurrentActorProviderInterface;
use App\Application\User\UserGroup\UserGroupRegistryInterface;
use App\Application\User\UserProfile\UserDisplayNameResolver;
use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserProfileRepositoryInterface;
use Symfony\Bundle\SecurityBundle\Security;

final class SecurityCurrentActorProvider implements CurrentActorProviderInterface
{
    /**
     * Actor, разрешенный в рамках текущего запроса (request-scope memoization).
     */
    private ?CurrentActor $actor = null;

    public function __construct(
        private Security $security,
        private UserGroupRegistryInterface $userGroupRegistry,
        private UserDisplayNameResolver $userDisplayNameResolver,
        private UserProfileRepositoryInterface $userProfileRepository,
    ) {}

    public function getCurrentActor(): CurrentActor
    {
        if ($this->actor !== null) {
            return $this->actor;
        }

        $securityUser = $this->security->getUser();

        if ($securityUser instanceof UserSecurityAdapter) {
            $user = $securityUser->getDomainUser();

            return $this->actor = new CurrentActor(
                $user->getId(),
                array_values($user->getGroupIds()),
                true,
                $this->resolveDisplayName($user),
            );
        }

        $guestGroupId = $this->userGroupRegistry->getForGuestsGroupId();

        return $this->actor = new CurrentActor(
            0,
            $guestGroupId !== null ? [$guestGroupId] : [],
            false,
        );
    }

    private function resolveDisplayName(User $user): ?string
    {
        $displayName = $this->userDisplayNameResolver->resolve(
            $user,
            $this->userProfileRepository->findByUserId($user->getId()),
        );

        return $displayName !== '' ? $displayName : null;
    }
}
