<?php

namespace App\Application\WebApp\Page\Routing\DTO;

final class RouteCategory
{
    public function __construct(
        private string $code,
        private string $label,
        private int $order,
    ) {}

    public function getCode(): string
    {
        return $this->code;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getOrder(): int
    {
        return $this->order;
    }
}
