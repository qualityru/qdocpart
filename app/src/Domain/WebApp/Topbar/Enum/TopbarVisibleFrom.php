<?php

namespace App\Domain\WebApp\Topbar\Enum;

/** Минимальный Bootstrap-breakpoint, с которого элемент топбара виден. */
enum TopbarVisibleFrom: string
{
    case Always = 'always';
    case Sm = 'sm';
    case Md = 'md';
    case Lg = 'lg';
    case Xl = 'xl';
    case Xxl = 'xxl';
}
