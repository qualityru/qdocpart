<?php

declare(strict_types=1);

namespace App\Application\WebApp\Api\Handler;

use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Handler\EndpointHandlerInterface;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;

/**
 * Fallback handler: неизвестный путь под /api/* → 404 JSON.
 */
final class ApiNotFoundEndpointHandler implements EndpointHandlerInterface
{
    public function handle(ResolveEndpointResultInput $input): EndpointResult
    {
        return EndpointResult::failure(
            'endpoint.error.not_found',
            404,
            errorCode: 'not_found',
        );
    }
}
