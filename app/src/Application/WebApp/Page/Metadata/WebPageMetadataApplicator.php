<?php

namespace App\Application\WebApp\Page\Metadata;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;
use App\Domain\WebApp\Page\Entity\Content;
use App\Domain\WebApp\Page\Entity\WebPage;
use App\Domain\WebApp\Page\Enum\PageType;

final class WebPageMetadataApplicator implements WebPageMetadataApplicatorInterface
{
    public function apply(WebPage $webPage, ResolveWebPageInput $input, WebPageLookupResult $lookupResult): void
    {
        match ($lookupResult->getResourceType()) {
            PageType::SYSTEM => $this->applyFromRouteAttributes($webPage, $input),
            PageType::CONTENT => $this->applyFromContent($webPage, $lookupResult),
        };
    }

    private function applyFromRouteAttributes(WebPage $webPage, ResolveWebPageInput $input): void
    {
        $webPage
            ->setH1Tag($this->stringAttribute($input, '_h1'))
            ->setTitleTag($this->stringAttribute($input, '_title'))
            ->setMetaDescriptionTag($this->stringAttribute($input, '_meta_description'))
            ->setMetaKeywordsTag($this->stringAttribute($input, '_meta_keywords'))
            ->setMetaAuthorTag($this->stringAttribute($input, '_meta_author'));
    }

    private function applyFromContent(WebPage $webPage, WebPageLookupResult $lookupResult): void
    {
        $resource = $lookupResult->getResource();
        if (!$resource instanceof Content) {
            return;
        }

        $h1 = $this->nonEmptyString($resource->getValue());
        $title = $this->nonEmptyString($resource->getTitleTag()) ?: $h1;

        $webPage
            ->setH1Tag($h1)
            ->setTitleTag($title)
            ->setMetaDescriptionTag($this->nonEmptyString($resource->getDescriptionTag()) ?: $this->nonEmptyString($resource->getDescription()))
            ->setMetaKeywordsTag($this->nonEmptyString($resource->getKeywordsTag()))
            ->setMetaAuthorTag($this->nonEmptyString($resource->getAuthorTag()));
    }

    private function stringAttribute(ResolveWebPageInput $input, string $name): string
    {
        $value = $input->getAttribute($name);

        return is_string($value) ? $value : '';
    }

    private function nonEmptyString(?string $value): string
    {
        return $value ?? '';
    }
}
