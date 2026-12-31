<?php

namespace App\Application\WebApp\Endpoint\Handler;

interface EndpointHandlerRegistryInterface
{
    public function find(string $handlerClass): ?EndpointHandlerInterface;
}
