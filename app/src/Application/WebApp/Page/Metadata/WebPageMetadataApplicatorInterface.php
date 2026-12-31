<?php

namespace App\Application\WebApp\Page\Metadata;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;
use App\Domain\WebApp\Page\Entity\WebPage;

interface WebPageMetadataApplicatorInterface
{
    public function apply(WebPage $webPage, ResolveWebPageInput $input, WebPageLookupResult $lookupResult): void;
}
