<?php

/**
 * Билдер для текстовой страницы клиентской части. Будет использоваться, когда текстовые страницы перестанут управляться старым ядром Docpart, т.е. когда клиентская часть сайта начнет управляться Symfony
*/

namespace App\Application\WebApp\Page\Builder;

use App\Domain\WebApp\Page\Entity\WebPage;
use App\Domain\WebApp\Page\Enum\PageType;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Application\WebApp\Page\Builder\WebPageBuilderInterface;

class ContentWebPageBuilder implements WebPageBuilderInterface
{

    public function __construct(
        ){}


    public function build(ResolveWebPageInput $input): WebPage
    {
        $webPage = new WebPage(PageType::CONTENT);

        // TODO: тело страницы, модули и прочая специфика content-страницы.

        return $webPage;
    }
}

?>