<?php

declare(strict_types=1);

namespace App\Application\WebApp\AdminBanner\Handler;

use App\Application\WebApp\AdminBanner\AdminBannerSnapshotProviderInterface;
use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Handler\EndpointHandlerInterface;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;

/**
 * Handler snapshot баннеров админки для endpoint pipeline.
 */
final class AdminBannerSnapshotEndpointHandler implements EndpointHandlerInterface
{
    public function __construct(
        private AdminBannerSnapshotProviderInterface $snapshotProvider,
    ) {}

    public function handle(ResolveEndpointResultInput $input): EndpointResult
    {
        $route = $input->getQueryParams()['route'] ?? '';
        $routeName = is_string($route) ? $route : '';

        return EndpointResult::success($this->snapshotProvider->getSnapshot($routeName));
    }
}
