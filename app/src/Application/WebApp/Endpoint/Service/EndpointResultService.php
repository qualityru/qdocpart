<?php

declare(strict_types=1);

namespace App\Application\WebApp\Endpoint\Service;

use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Exception\EndpointHandlerNotFoundException;
use App\Application\WebApp\Endpoint\Handler\EndpointHandlerRegistryInterface;
use App\Application\WebApp\Endpoint\Security\EndpointAccessCheckerInterface;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;

/**
 * Оркестратор endpoint pipeline: access → handler → EndpointResult.
 */
final class EndpointResultService
{
    public function __construct(
        private EndpointAccessCheckerInterface $endpointAccessChecker,
        private EndpointHandlerRegistryInterface $handlerRegistry,
    ) {}

    public function resolve(ResolveEndpointResultInput $input): EndpointResult
    {
        $this->endpointAccessChecker->checkAccess($input);

        $handler = $this->handlerRegistry->find($input->getHandlerClass());
        if ($handler === null) {
            throw new EndpointHandlerNotFoundException($input->getHandlerClass());
        }

        return $handler->handle($input);
    }
}
