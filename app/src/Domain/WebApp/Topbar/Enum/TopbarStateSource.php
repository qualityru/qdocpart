<?php

namespace App\Domain\WebApp\Topbar\Enum;

enum TopbarStateSource: string
{
    case None = 'none';
    case Comms = 'comms';
    case Counter = 'counter';
    case Stock = 'stock';
}
