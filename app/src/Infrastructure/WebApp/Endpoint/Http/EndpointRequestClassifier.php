<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Endpoint\Http;

use Symfony\Component\HttpFoundation\Request;

/**
 * Endpoint-запрос по атрибуту маршрута _route_type (ajax, api).
 */
final class EndpointRequestClassifier
{
    /** @var list<string> */
    private const ENDPOINT_ROUTE_TYPES = ['ajax', 'api'];

    public function isEndpointRequest(Request $request): bool
    {
        $routeType = $request->attributes->get('_route_type');

        return is_string($routeType) && in_array($routeType, self::ENDPOINT_ROUTE_TYPES, true);
    }

    public function isAjaxRequest(Request $request): bool
    {
        return $request->attributes->get('_route_type') === 'ajax';
    }
}
