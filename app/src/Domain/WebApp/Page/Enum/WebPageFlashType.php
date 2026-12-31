<?php

namespace App\Domain\WebApp\Page\Enum;

/**
 * Тип flash-сообщения страницы. Значение совпадает с label flash-бага Symfony,
 * по которому twig выбирает оформление (alert-success / alert-danger).
 */
enum WebPageFlashType: string
{
    case SUCCESS = 'success';
    case DANGER = 'danger';
}
