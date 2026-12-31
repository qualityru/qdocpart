<?php

declare(strict_types=1);

namespace App\Application\WebApp\Endpoint\Exception;

/**
 * Доступ к endpoint запрещён (system_access по _access_routes).
 */
final class EndpointAccessDeniedException extends \RuntimeException
{
}
