<?php

namespace App\Domain\WebApp\Page\DTO;

/**
 * Данные редиректа страницы (PRG после обработки POST): целевой маршрут и flash-сообщения.
 * Указывается в WebPage вместо данных для рендеринга - тогда страница не отображается, а выполняется редирект.
 */
final class WebPageRedirect
{
    /**
     * @param array<string, mixed>       $routeParams   параметры целевого маршрута
     * @param list<WebPageFlashMessage>  $flashMessages сообщения, показываемые после редиректа
     */
    public function __construct(
        private string $routeName,
        private array $routeParams = [],
        private array $flashMessages = [],
    ) {}

    public function getRouteName(): string
    {
        return $this->routeName;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRouteParams(): array
    {
        return $this->routeParams;
    }

    /**
     * @return list<WebPageFlashMessage>
     */
    public function getFlashMessages(): array
    {
        return $this->flashMessages;
    }
}
