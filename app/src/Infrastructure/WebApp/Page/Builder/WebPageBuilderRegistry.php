<?php

namespace App\Infrastructure\WebApp\Page\Builder;

use App\Application\WebApp\Page\Builder\WebPageBuilderInterface;
use App\Application\WebApp\Page\Builder\WebPageBuilderRegistryInterface;
use Psr\Container\ContainerInterface;

class WebPageBuilderRegistry implements WebPageBuilderRegistryInterface
{
    public function __construct(
        private ContainerInterface $webPageBuilders
    ) {}

    public function find(string $builderClass): ?WebPageBuilderInterface
    {
        if (!$this->webPageBuilders->has($builderClass)) {
            return null;
        }

        $builder = $this->webPageBuilders->get($builderClass);
        if (!$builder instanceof WebPageBuilderInterface) {
            return null;
        }

        return $builder;
    }
}

