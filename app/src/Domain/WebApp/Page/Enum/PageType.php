<?php

namespace App\Domain\WebApp\Page\Enum;

enum PageType: string
{
    case SYSTEM = 'system';
    case CONTENT = 'content';
    case ERROR = 'error';
}

