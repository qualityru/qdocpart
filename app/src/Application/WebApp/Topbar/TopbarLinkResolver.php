<?php

namespace App\Application\WebApp\Topbar;

use App\Domain\WebApp\Topbar\Enum\TopbarLinkType;

final class TopbarLinkResolver
{
    public function __construct(
        private TopbarRouteUrlGeneratorInterface $routeUrlGenerator,
        private TopbarDomainPathProviderInterface $domainPathProvider,
        private string $docpartAdminDir,
    ) {}

    public function buildRawUrl(TopbarLinkType $type, string $ref): ?string
    {
        return match ($type) {
            TopbarLinkType::Url => $this->normalizeUrlRef($ref),
            TopbarLinkType::Route => $this->routeRawUrl($ref),
            TopbarLinkType::None => null,
        };
    }

    public function buildResolvedUrl(TopbarLinkType $type, string $ref): ?string
    {
        $raw = $this->buildRawUrl($type, $ref);
        if ($raw === null) {
            return null;
        }

        if ($this->isAbsoluteUrl($raw)) {
            return $raw;
        }

        return str_replace('<backend>', $this->docpartAdminDir, $raw);
    }

    public function stripQueryFromRef(?string $ref): ?string
    {
        if ($ref === null || $ref === '') {
            return $ref;
        }

        foreach (['?', '#'] as $separator) {
            $pos = strpos($ref, $separator);
            if ($pos !== false) {
                $ref = substr($ref, 0, $pos);
            }
        }

        return $ref;
    }

    private function normalizeUrlRef(string $ref): string
    {
        if ($ref === '@domain_path') {
            return $this->domainPathProvider->getDomainPath();
        }

        return $ref;
    }

    private function routeRawUrl(string $routeName): ?string
    {
        return $this->routeUrlGenerator->generate($routeName);
    }

    private function isAbsoluteUrl(string $url): bool
    {
        return str_starts_with($url, '//')
            || preg_match('~^[a-z][a-z0-9+.\-]*://~i', $url) === 1;
    }
}
