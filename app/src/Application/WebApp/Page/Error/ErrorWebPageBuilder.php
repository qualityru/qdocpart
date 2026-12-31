<?php

namespace App\Application\WebApp\Page\Error;

use App\Application\WebApp\Page\Context\WebPageContextBuilderResolverInterface;
use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Domain\WebApp\Page\Entity\WebPage;
use App\Domain\WebApp\Page\Enum\PageType;
use App\Domain\WebApp\Page\Enum\WebPageArea;

final class ErrorWebPageBuilder
{
    public function __construct(
        private string $docpartAdminDir,
        private WebPageAreaResolverInterface $webPageAreaResolver,
        private WebPageContextBuilderResolverInterface $webPageContextBuilderResolver,
    ) {}

    public function build(int $statusCode, string $path): WebPage
    {
        $area = $this->webPageAreaResolver->resolveFromPath($path);
        $displayStatusCode = $this->normalizeDisplayStatusCode($statusCode);
        [$title, $message] = $this->resolveTexts($displayStatusCode);

        $webPage = new WebPage(PageType::ERROR);
        $webPage
            ->setH1Tag($title)
            ->setTitleTag($title)
            ->setMetaDescriptionTag($message)
            ->setMetaKeywordsTag('')
            ->setMetaAuthorTag('Docpart')
            ->addData([
                'statusCode' => $displayStatusCode,
                'message' => $message,
                'homeUrl' => $this->resolveHomeUrl($area),
            ]);

        $this->applyContextData($webPage, $path);

        return $webPage;
    }

    private function applyContextData(WebPage $webPage, string $path): void
    {
        try {
            $input = new ResolveWebPageInput('', '', ['url' => ltrim($path, '/')]);
            $contextBuilder = $this->webPageContextBuilderResolver->resolve($input);
            $webPage->setContextData($contextBuilder->build($input));
        } catch (\Throwable) {
        }
    }

    private function resolveHomeUrl(WebPageArea $area): string
    {
        return $area === WebPageArea::ADMIN
            ? '/' . $this->docpartAdminDir
            : '/';
    }

    private function normalizeDisplayStatusCode(int $statusCode): int
    {
        return match (true) {
            $statusCode === 403, $statusCode === 404, $statusCode === 500 => $statusCode,
            $statusCode >= 500 => 500,
            default => 404,
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveTexts(int $statusCode): array
    {
        return match ($statusCode) {
            403 => ['Доступ запрещён', 'У вас нет прав для просмотра этой страницы.'],
            404 => ['Страница не найдена', 'Запрошенная страница не существует или была удалена.'],
            500 => ['Внутренняя ошибка сервера', 'Произошла ошибка. Попробуйте позже или вернитесь на главную.'],
            default => ['Ошибка', 'Запрос не может быть выполнен.'],
        };
    }
}
