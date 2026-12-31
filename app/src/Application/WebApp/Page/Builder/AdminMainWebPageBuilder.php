<?php

namespace App\Application\WebApp\Page\Builder;

use App\Domain\WebApp\Page\Entity\WebPage;
use App\Domain\WebApp\Page\Enum\PageType;

//Для переводов - интерфейс. Пока переводы делаем на уровне twig-шаблонов, а не в коде, чтобы не было утечки Infrastructure в Application
//use Symfony\Contracts\Translation\TranslatorInterface;

//Единый провайдер меню: отдаёт дерево меню по коду, уже отфильтрованное по доступу актора
use App\Application\WebApp\Menu\MenuProviderInterface;
use App\Application\WebApp\Menu\MenuCode;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;

use App\Application\WebApp\Page\Builder\WebPageBuilderInterface;

class AdminMainWebPageBuilder implements WebPageBuilderInterface
{

    public function __construct(
            private MenuProviderInterface $menuProvider
        ){}


    public function build(ResolveWebPageInput $input): WebPage
    {
        $webPage = new WebPage(PageType::SYSTEM);

        //Нужно сформировать данные для страницы:
        // - основное содержимое (кнопки главной ПУ, только доступные текущему актору)
        $controlGroups = $this->menuProvider->getAccessibleMenu(MenuCode::AdminControlPanel->value);
        $webPage->addData( ['controlGroups' => $controlGroups] ) ;

        // - объекты графиков статистики
        // - объекты для topbar и sidebar

        return $webPage;
    }
}

?>