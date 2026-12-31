<?php

namespace App\Infrastructure\WebApp\Page\Http\Controller;

use App\Domain\WebApp\Page\Entity\WebPage;
use App\Infrastructure\WebApp\Page\Template\WebPageViewRenderer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

//Класс котроллера для простой пользовательской страницы. Пока заготовка. Уже рабочая. Начнет использоваться, когда клиентская часть сайта начнет работать на Symfony

class ContentController extends AbstractController
{
    public function __construct(
        private WebPageViewRenderer $webPageViewRenderer,
    ) {}

    public function content(WebPage $webPage): Response
    {
        return $this->webPageViewRenderer->renderWebPage($webPage, 'index.html.twig');
    }
}
