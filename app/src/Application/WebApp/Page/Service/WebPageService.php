<?php

namespace App\Application\WebApp\Page\Service;

use App\Application\WebApp\Page\Breadcrumbs\WebPageBreadcrumbsResolverInterface;
use App\Application\WebApp\Page\Builder\WebPageBuilderRegistryInterface;
use App\Application\WebApp\Page\Builder\WebPagePostHandlerInterface;
use App\Application\WebApp\Page\Context\WebPageContextBuilderResolverInterface;
use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\Metadata\WebPageMetadataApplicatorInterface;
use App\Application\WebApp\Page\Exception\WebPageNotFoundException;
use App\Application\WebApp\Page\Lookup\WebPageLookupRegistryInterface;
use App\Application\WebApp\Page\Security\WebPageAccessCheckerInterface;
use App\Domain\WebApp\Page\Entity\WebPage;

class WebPageService
{
    public function __construct(
        private WebPageBuilderRegistryInterface $webPageBuilders,
        private WebPageLookupRegistryInterface $webPageLookups,
        private WebPageAccessCheckerInterface $webPageAccessChecker,
        private WebPageContextBuilderResolverInterface $webPageContextBuilderResolver,
        private WebPageMetadataApplicatorInterface $webPageMetadataApplicator,
        private WebPageBreadcrumbsResolverInterface $webPageBreadcrumbsResolver,
    ) {}

    public function resolve(ResolveWebPageInput $input): ?WebPage
    {
        $lookup = $this->webPageLookups->find($input->getLookupClass());
        if ($lookup === null) {
            throw new WebPageNotFoundException('Lookup service was not found.');
        }
        if (!$webPageLookupResult = $lookup->lookup($input)) {
            throw new WebPageNotFoundException('Requested page was not found.');
        }

        $this->webPageAccessChecker->checkAccess($input, $webPageLookupResult);

        $builder = $this->webPageBuilders->find($input->getBuilderClass());
        if ($builder === null) {
            return null;
        }

        // POST-запрос страницы, у которой есть обработчик: записываем данные и возвращаем WebPage с редиректом (PRG).
        // Read-pipeline (build, метаданные, крошки, контекст) в этом случае не выполняется - его результат не используется.
        if ($input->isMethod('POST') && $builder instanceof WebPagePostHandlerInterface) {
            return $builder->handlePost($input);
        }

        $webPage = $builder->build($input);

        $this->webPageMetadataApplicator->apply($webPage, $input, $webPageLookupResult);

        // Крошки строим после метаданных, чтобы активное звено могло взять готовый h1.
        $breadcrumbsBuilder = $this->webPageBreadcrumbsResolver->resolve($input, $webPageLookupResult);
        if ($breadcrumbsBuilder !== null) {
            $webPage->setBreadcrumbItems($breadcrumbsBuilder->build($input, $webPageLookupResult, $webPage));
        }

        $contextBuilder = $this->webPageContextBuilderResolver->resolve($input);
        $webPage->setContextData($contextBuilder->build($input));

        return $webPage;
    }
}
