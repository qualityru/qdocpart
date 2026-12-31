<?php

namespace App\Application\WebApp\Page\DTO;

class ResolveWebPageInput
{
    /**
     * @param array<string, mixed> $attributes атрибуты маршрута и Request
     * @param array<string, mixed> $bodyParams параметры тела запроса (нужны обработчику POST)
     */
    public function __construct(
        private string $lookupClass,
        private string $builderClass,
        private array $attributes,
        private array $bodyParams = [],
        private string $method = 'GET'
    ) {}

    public function getLookupClass(): string
    {
        return $this->lookupClass;
    }

    public function getBuilderClass(): string
    {
        return $this->builderClass;
    }

    /**
     * Класс строителя крошек из route-атрибута _breadcrumbs_builder.
     * Опционален: если не задан - применяется дефолт по типу страницы.
     */
    public function getBreadcrumbsBuilderClass(): ?string
    {
        $value = $this->getAttribute('_breadcrumbs_builder');

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return mixed
     */
    public function getAttribute(string $name, mixed $default = null): mixed
    {
        return $this->attributes[$name] ?? $default;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function isMethod(string $method): bool
    {
        return strtoupper($this->method) === strtoupper($method);
    }

    /**
     * @return array<string, mixed>
     */
    public function getBodyParams(): array
    {
        return $this->bodyParams;
    }

    public function getBodyParam(string $name, mixed $default = null): mixed
    {
        return $this->bodyParams[$name] ?? $default;
    }

    /**
     * Имя текущего маршрута - для редиректа на GET того же маршрута (PRG).
     */
    public function getRouteName(): ?string
    {
        $value = $this->getAttribute('_route');

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRouteParams(): array
    {
        $value = $this->getAttribute('_route_params');

        return is_array($value) ? $value : [];
    }
}

