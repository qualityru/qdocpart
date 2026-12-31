<?php

namespace App\Application\WebApp\Page\DTO;

use App\Domain\WebApp\Page\Enum\PageType;

final class WebPageLookupResult
{
    public function __construct(
        private PageType $resourceType,
        private object $resource
    ) {}

    public function getResourceType(): PageType
    {
        return $this->resourceType;
    }

    public function getResource(): object
    {
        return $this->resource;
    }
}

