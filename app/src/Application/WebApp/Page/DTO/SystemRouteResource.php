<?php

namespace App\Application\WebApp\Page\DTO;

/**
 * Ресурс системной страницы. Идентичность системной страницы - это имя ее маршрута.
 * Используется как resource в WebPageLookupResult для страниц типа PageType::SYSTEM.
 */
final class SystemRouteResource
{
    public function __construct(
        private string $routeName
    ) {}

    public function getRouteName(): string
    {
        return $this->routeName;
    }
}
