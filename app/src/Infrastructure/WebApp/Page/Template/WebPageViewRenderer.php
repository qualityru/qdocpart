<?php

namespace App\Infrastructure\WebApp\Page\Template;

use App\Application\WebApp\Page\Template\TemplateFileResolverInterface;
use App\Domain\WebApp\Page\Entity\WebPage;
use App\Domain\WebApp\Page\Enum\WebPageArea;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final class WebPageViewRenderer
{
    public function __construct(
        private Environment $twig,
        private TemplateFileResolverInterface $templateFileResolver,
    ) {}

    public function renderWebPage(WebPage $webPage, string $relativePath, int $status = 200, array $extraParams = []): Response
    {
        // Страница с редиректом (результат обработки POST) не содержит данных для рендеринга: нужен WebPageRedirectResponder.
        if ($webPage->getRedirect() !== null) {
            throw new \LogicException('WebPage with redirect must not be rendered.');
        }

        $contextData = $webPage->getContextData();
        if ($contextData === null) {
            throw new \LogicException('WebPage contextData is required to resolve template area.');
        }

        return $this->render(
            $contextData->getArea(),
            $relativePath,
            array_merge(['webPage' => $webPage], $extraParams),
            $status,
        );
    }

    public function render(WebPageArea $area, string $relativePath, array $params = [], int $status = 200): Response
    {
        $template = $this->templateFileResolver->resolve($area, $relativePath);

        return new Response($this->twig->render($template, $params), $status);
    }
}
