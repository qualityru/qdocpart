<?php

namespace App\Application\WebApp\Endpoint\Handler;

use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;

interface EndpointHandlerInterface
{
    public function handle(ResolveEndpointResultInput $input): EndpointResult;
}
