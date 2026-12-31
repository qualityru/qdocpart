<?php

namespace App\Application\WebApp\Page\Context;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Domain\WebApp\Page\DTO\WebPageContextData;

interface WebPageContextBuilderInterface
{
    public function build(ResolveWebPageInput $input): WebPageContextData;
}
