<?php

namespace App\Application\WebApp\Page\Security;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;
use App\Application\WebApp\Page\Exception\WebPageAccessDeniedException;

interface WebPageAccessCheckerInterface
{
    /**
     * @throws WebPageAccessDeniedException
     */
    public function checkAccess(ResolveWebPageInput $input, WebPageLookupResult $lookupResult): void;
}
