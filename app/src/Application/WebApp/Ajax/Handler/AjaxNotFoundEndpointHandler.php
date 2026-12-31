<?php

declare(strict_types=1);

namespace App\Application\WebApp\Ajax\Handler;

use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Handler\EndpointHandlerInterface;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;

/**
 * Fallback handler: неизвестный путь под /ajax/* (админка или клиент) → 404 JSON.
 */
final class AjaxNotFoundEndpointHandler implements EndpointHandlerInterface
{
    public function handle(ResolveEndpointResultInput $input): EndpointResult
    {
        return EndpointResult::failure(
            'endpoint.error.ajax_not_found',
            404,
            errorCode: 'not_found',
        );
    }
}
