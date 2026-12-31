<?php

declare(strict_types=1);

namespace App\Application\WebApp\Endpoint\Exception;

/**
 * Handler endpoint не найден в реестре (_handler).
 */
final class EndpointHandlerNotFoundException extends \RuntimeException
{
    public function __construct(string $handlerClass)
    {
        parent::__construct(sprintf('Endpoint handler was not found: %s', $handlerClass));
    }
}
