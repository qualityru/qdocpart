<?php

namespace App\Application\WebApp\Endpoint\Security;

use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Exception\EndpointAccessDeniedException;

interface EndpointAccessCheckerInterface
{
    /**
     * @throws EndpointAccessDeniedException
     */
    public function checkAccess(ResolveEndpointResultInput $input): void;
}
