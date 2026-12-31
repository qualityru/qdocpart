<?php

namespace App\Domain\WebApp\Topbar\Enum;

enum TopbarLinkType: string
{
    case None = 'none';
    case Url = 'url';
    case Route = 'route';
}
