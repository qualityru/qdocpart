<?php

declare(strict_types=1);

namespace App\Application\WebApp\Endpoint\DTO;

/**
 * DTO входа endpoint pipeline (AJAX/API): атрибуты маршрута и данные HTTP-запроса.
 */
final class ResolveEndpointResultInput
{
    /**
     * @param list<string>              $accessRoutes Имена page-маршрутов из _access_routes
     * @param array<string, mixed>      $attributes   Атрибуты Symfony Request (включая _route, _handler)
     * @param array<string, mixed>      $queryParams
     * @param array<string, mixed>      $bodyParams
     */
    public function __construct(
        private string $handlerClass,
        private array $accessRoutes,
        private array $attributes,
        private array $queryParams,
        private array $bodyParams,
        private string $method,
    ) {}

    public function getHandlerClass(): string
    {
        return $this->handlerClass;
    }

    /**
     * @return list<string>
     */
    public function getAccessRoutes(): array
    {
        return $this->accessRoutes;
    }

    /**
     * @return array<string, mixed>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * @return mixed
     */
    public function getAttribute(string $name, mixed $default = null): mixed
    {
        return $this->attributes[$name] ?? $default;
    }

    public function getRouteName(): ?string
    {
        $route = $this->getAttribute('_route');

        return is_string($route) && $route !== '' ? $route : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getQueryParams(): array
    {
        return $this->queryParams;
    }

    /**
     * @return array<string, mixed>
     */
    public function getBodyParams(): array
    {
        return $this->bodyParams;
    }

    public function getMethod(): string
    {
        return $this->method;
    }
}
