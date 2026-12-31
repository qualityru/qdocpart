<?php

declare(strict_types=1);

namespace App\Application\WebApp\Endpoint\Security;

use App\Application\User\Security\CurrentActorProviderInterface;
use App\Application\User\UserGroup\UserGroupRegistryInterface;
use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Exception\EndpointAccessDeniedException;
use App\Application\WebApp\Page\Security\SystemAccessRepositoryInterface;

/**
 * Проверка доступа к endpoint по _access_routes: привязанные page-маршруты и system_access.
 */
final class EndpointAccessChecker implements EndpointAccessCheckerInterface
{
    public function __construct(
        private CurrentActorProviderInterface $currentActorProvider,
        private UserGroupRegistryInterface $userGroupRegistry,
        private SystemAccessRepositoryInterface $systemAccessRepository,
    ) {}

    public function checkAccess(ResolveEndpointResultInput $input): void
    {
        $accessRoutes = $input->getAccessRoutes();

        if (in_array('*', $accessRoutes, true)) {
            return;
        }

        if ($accessRoutes === []) {
            throw new EndpointAccessDeniedException();
        }

        $accessByRoute = $this->systemAccessRepository->findAllowedGroupIdsByRouteNames($accessRoutes);
        $actor = $this->currentActorProvider->getCurrentActor();

        foreach ($accessRoutes as $routeName) {
            $allowedRootGroupIds = $accessByRoute[$routeName] ?? [];
            if ($allowedRootGroupIds === []) {
                continue;
            }

            if ($this->userGroupRegistry->anyInSubtrees($actor->getGroupIds(), $allowedRootGroupIds)) {
                return;
            }
        }

        throw new EndpointAccessDeniedException();
    }
}
