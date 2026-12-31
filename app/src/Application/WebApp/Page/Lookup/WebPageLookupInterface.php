<?php

namespace App\Application\WebApp\Page\Lookup;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;

interface WebPageLookupInterface
{
    public function lookup(ResolveWebPageInput $input): ?WebPageLookupResult;
}

