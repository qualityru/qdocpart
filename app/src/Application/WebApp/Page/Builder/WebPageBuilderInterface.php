<?php

//Интерфейс, общий для всех WebPageBuilder

namespace App\Application\WebApp\Page\Builder;

use App\Domain\WebApp\Page\Entity\WebPage;
use App\Application\WebApp\Page\DTO\ResolveWebPageInput;

interface WebPageBuilderInterface
{
    public function build(ResolveWebPageInput $input): WebPage;
}

?>