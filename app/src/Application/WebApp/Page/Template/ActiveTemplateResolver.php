<?php

namespace App\Application\WebApp\Page\Template;

/**
 * Возвращает имя активного набора шаблонов (base, customer, и т.д.).
 */
final class ActiveTemplateResolver
{
    public function __construct(
        private string $activeTemplate,
    ) {}

    public function resolve(): string
    {
        return $this->activeTemplate;
    }
}
