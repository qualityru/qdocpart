<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Endpoint\Handler;

use App\Application\WebApp\Endpoint\Handler\EndpointHandlerInterface;
use App\Application\WebApp\Endpoint\Handler\EndpointHandlerRegistryInterface;
use Psr\Container\ContainerInterface;

final class EndpointHandlerRegistry implements EndpointHandlerRegistryInterface
{
    public function __construct(
        private ContainerInterface $endpointHandlers,
    ) {}

    public function find(string $handlerClass): ?EndpointHandlerInterface
    {
        if (!$this->endpointHandlers->has($handlerClass)) {
            return null;
        }

        $handler = $this->endpointHandlers->get($handlerClass);
        if (!$handler instanceof EndpointHandlerInterface) {
            return null;
        }

        return $handler;
    }
}
