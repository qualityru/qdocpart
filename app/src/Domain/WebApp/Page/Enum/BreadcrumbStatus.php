<?php

namespace App\Domain\WebApp\Page\Enum;

/**
 * Статус звена хлебных крошек. Нужен, чтобы шаблон/CSS различали обычные,
 * недоступные (403) и несуществующие (404) звенья без парсинга подписи.
 */
enum BreadcrumbStatus: string
{
    case Normal = 'normal';
    case Forbidden = 'forbidden';
    case NotFound = 'not_found';
}
