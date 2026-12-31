<?php

namespace App\Infrastructure\WebApp\Page\Lookup;

use App\Application\WebApp\Page\Lookup\WebPageLookupInterface;
use App\Application\WebApp\Page\Lookup\WebPageLookupRegistryInterface;
use Psr\Container\ContainerInterface;

class WebPageLookupRegistry implements WebPageLookupRegistryInterface
{
    public function __construct(
        private ContainerInterface $webPageLookups
    ) {}

    public function find(string $lookupClass): ?WebPageLookupInterface
    {
        if (!$this->webPageLookups->has($lookupClass)) {
            return null;
        }

        $lookup = $this->webPageLookups->get($lookupClass);
        if (!$lookup instanceof WebPageLookupInterface) {
            return null;
        }

        return $lookup;
    }
}

