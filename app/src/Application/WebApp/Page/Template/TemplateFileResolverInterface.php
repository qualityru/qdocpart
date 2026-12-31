<?php

namespace App\Application\WebApp\Page\Template;

use App\Domain\WebApp\Page\Enum\WebPageArea;

interface TemplateFileResolverInterface
{
    public function resolve(WebPageArea $area, string $relativePath): string;
}
