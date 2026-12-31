<?php

//Опциональный интерфейс для тех WebPageBuilder, страницы которых обрабатывают POST-запросы (сохранение данных).
//Реализуется тем же классом, что и WebPageBuilderInterface: в роутинге по-прежнему указывается только _builder.
//Возвращает WebPage без данных для рендеринга, но с данными редиректа (PRG), поэтому read-pipeline на POST не выполняется.

namespace App\Application\WebApp\Page\Builder;

use App\Application\WebApp\Page\DTO\ResolveWebPageInput;
use App\Domain\WebApp\Page\Entity\WebPage;

interface WebPagePostHandlerInterface
{
    public function handlePost(ResolveWebPageInput $input): WebPage;
}
