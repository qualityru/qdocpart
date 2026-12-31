<?php

namespace App\Application\WebApp\Page\Security;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\DTO\SystemRouteResource;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;
use App\Application\WebApp\Page\Enum\WebPageDenyBehavior;
use App\Application\WebApp\Page\Exception\WebPageAccessDeniedException;
use App\Application\User\Security\CurrentActorProviderInterface;
use App\Application\User\UserGroup\UserGroupRegistryInterface;
use App\Domain\WebApp\Page\Entity\Content;
use App\Domain\WebApp\Page\Enum\PageType;

final class WebPageAccessChecker implements WebPageAccessCheckerInterface
{
    public function __construct(
        private CurrentActorProviderInterface $currentActorProvider,
        private UserGroupRegistryInterface $userGroupRegistry,
        private ContentAccessRepositoryInterface $contentAccessRepository,
        private SystemAccessRepositoryInterface $systemAccessRepository,
    ) {}

    public function checkAccess(ResolveWebPageInput $input, WebPageLookupResult $lookupResult): void
    {
        match ($lookupResult->getResourceType()) {
            PageType::CONTENT => $this->checkContentAccess($input, $lookupResult),
            PageType::SYSTEM => $this->checkSystemAccess($input, $lookupResult),
        };
    }

    private function checkContentAccess(ResolveWebPageInput $input, WebPageLookupResult $lookupResult): void
    {
        $resource = $lookupResult->getResource();
        if (!$resource instanceof Content) {
            return;
        }

        $allowedRootGroupIds = $this->contentAccessRepository->findAllowedGroupIdsByContentId($resource->getId());
        $this->denyUnlessAllowed($input, $allowedRootGroupIds);
    }

    private function checkSystemAccess(ResolveWebPageInput $input, WebPageLookupResult $lookupResult): void
    {
        $resource = $lookupResult->getResource();
        if (!$resource instanceof SystemRouteResource) {
            return;
        }

        $allowedRootGroupIds = $this->systemAccessRepository->findAllowedGroupIdsByRouteName($resource->getRouteName());
        $this->denyUnlessAllowed($input, $allowedRootGroupIds);
    }

    /**
     * @param list<int> $allowedRootGroupIds Явные группы из content_access / system_access (без разворота потомков).
     */
    private function denyUnlessAllowed(ResolveWebPageInput $input, array $allowedRootGroupIds): void
    {
        if ($allowedRootGroupIds === []) {
            $this->deny($input);

            return;
        }

        $actor = $this->currentActorProvider->getCurrentActor();
        if ($this->userGroupRegistry->anyInSubtrees($actor->getGroupIds(), $allowedRootGroupIds)) {
            return;
        }

        $this->deny($input);
    }

    private function deny(ResolveWebPageInput $input): void
    {
        throw new WebPageAccessDeniedException(
            WebPageDenyBehavior::fromMixed($input->getAttribute('_deny_behavior')),
        );
    }
}
