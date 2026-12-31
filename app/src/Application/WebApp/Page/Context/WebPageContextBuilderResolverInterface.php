<?php

namespace App\Application\WebApp\Page\Context;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;

interface WebPageContextBuilderResolverInterface
{
    public function resolve(ResolveWebPageInput $input): WebPageContextBuilderInterface;
}
