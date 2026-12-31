<?php

namespace App\Infrastructure\WebApp\Page\Lookup;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\Lookup\WebPageLookupInterface;
use App\Domain\WebApp\Page\Repository\ContentRepositoryInterface;
use App\Application\WebApp\Page\DTO\WebPageLookupResult;
use App\Domain\WebApp\Page\Entity\Content;
use App\Domain\WebApp\Page\Enum\PageType;

class ContentWebPageLookup implements WebPageLookupInterface
{
    public function __construct(
        private ContentRepositoryInterface $contentRepository
    ) {}

    public function lookup(ResolveWebPageInput $input): ?WebPageLookupResult
    {
        $url = $input->getAttribute('url');
        if (!is_string($url)) {
            return null;
        }

        $content = $this->findContent($url);
        if($content !== null){
            return new WebPageLookupResult(PageType::CONTENT, $content);
        }
        else{
            return null;
        }
    }


    private function findContent(string $url): ?Content
    {
        // Гипотетически, главной страницей может быть и системный маршрут.
        // Но в этом случае роутинг сработает раньше и lookup до этого класса не дойдет.
        if ($url === '') {
            return $this->contentRepository->findMain();
        }

        return $this->contentRepository->findByUrl($url);
    }
}

