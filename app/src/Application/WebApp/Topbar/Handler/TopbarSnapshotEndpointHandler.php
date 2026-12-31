<?php

declare(strict_types=1);

namespace App\Application\WebApp\Topbar\Handler;

use App\Application\User\Security\CurrentActorProviderInterface;
use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Handler\EndpointHandlerInterface;
use App\Application\WebApp\Topbar\TopbarSnapshotProviderInterface;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;

/**
 * Handler snapshot топбара админки для endpoint pipeline.
 */
final class TopbarSnapshotEndpointHandler implements EndpointHandlerInterface
{
    public function __construct(
        private TopbarSnapshotProviderInterface $snapshotProvider,
        private CurrentActorProviderInterface $currentActorProvider,
    ) {}

    public function handle(ResolveEndpointResultInput $input): EndpointResult
    {
        $actor = $this->currentActorProvider->getCurrentActor();

        return EndpointResult::success($this->snapshotProvider->getSnapshot($actor));
    }
}
