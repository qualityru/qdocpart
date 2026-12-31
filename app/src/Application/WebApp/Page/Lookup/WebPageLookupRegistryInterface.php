<?php

namespace App\Application\WebApp\Page\Lookup;

interface WebPageLookupRegistryInterface
{
    public function find(string $lookupClass): ?WebPageLookupInterface;
}

