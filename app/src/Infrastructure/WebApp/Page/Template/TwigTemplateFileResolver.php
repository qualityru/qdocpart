<?php

namespace App\Infrastructure\WebApp\Page\Template;

use App\Application\WebApp\Page\Template\TemplateFileResolverInterface;
use App\Application\WebApp\Page\Template\TemplatePathResolver;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use Twig\Environment;

final class TwigTemplateFileResolver implements TemplateFileResolverInterface
{
    public function __construct(
        private TemplatePathResolver $templatePathResolver,
        private Environment $twig,
    ) {}

    public function resolve(WebPageArea $area, string $relativePath): string
    {
        $primary = $this->templatePathResolver->resolve($area, $relativePath);
        if ($this->twig->getLoader()->exists($primary)) {
            return $primary;
        }

        return $this->templatePathResolver->resolveWithFallback($area, $relativePath);
    }
}
