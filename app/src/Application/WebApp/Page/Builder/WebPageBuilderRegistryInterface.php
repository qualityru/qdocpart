<?php

namespace App\Application\WebApp\Page\Builder;

interface WebPageBuilderRegistryInterface
{
    public function find(string $builderClass): ?WebPageBuilderInterface;
}

