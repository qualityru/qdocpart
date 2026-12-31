<?php

namespace App\Application\WebApp\Page\Template;

use App\Domain\WebApp\Page\Enum\WebPageArea;

final class TemplatePathResolver
{
    private const string FALLBACK_TEMPLATE = 'base';

    public function __construct(
        private ActiveTemplateResolver $activeTemplateResolver,
    ) {}

    public function resolve(WebPageArea $area, string $relativePath): string
    {
        $zone = $area === WebPageArea::ADMIN ? 'admin' : 'client';
        $template = $this->activeTemplateResolver->resolve();

        return sprintf('%s/%s/%s', $template, $zone, $relativePath);
    }

    public function resolveWithFallback(WebPageArea $area, string $relativePath): string
    {
        $zone = $area === WebPageArea::ADMIN ? 'admin' : 'client';

        return sprintf('%s/%s/%s', self::FALLBACK_TEMPLATE, $zone, $relativePath);
    }
}
