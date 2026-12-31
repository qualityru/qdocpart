<?php

namespace App\Application\WebApp\Page\Context;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\Http\WebPageAreaResolverInterface;
use App\Domain\WebApp\Page\Enum\WebPageArea;

final class WebPageContextBuilderResolver implements WebPageContextBuilderResolverInterface
{
    public function __construct(
        private WebPageAreaResolverInterface $webPageAreaResolver,
        private AdminWebPageContextBuilder $adminWebPageContextBuilder,
        private ClientWebPageContextBuilder $clientWebPageContextBuilder,
    ) {}

    public function resolve(ResolveWebPageInput $input): WebPageContextBuilderInterface
    {
        $url = (string) $input->getAttribute('url', '');
        $area = $this->webPageAreaResolver->resolveFromPath('/' . ltrim($url, '/'));

        return match ($area) {
            WebPageArea::ADMIN => $this->adminWebPageContextBuilder,
            WebPageArea::CLIENT => $this->clientWebPageContextBuilder,
        };
    }
}
