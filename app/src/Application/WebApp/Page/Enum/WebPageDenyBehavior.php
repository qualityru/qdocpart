<?php

namespace App\Application\WebApp\Page\Enum;

enum WebPageDenyBehavior: string
{
    case Forbidden = '403';
    case NotFound = '404';

    public static function fromMixed(mixed $value): self
    {
        return match ((string) $value) {
            self::NotFound->value => self::NotFound,
            default => self::Forbidden,
        };
    }
}
