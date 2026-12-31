<?php

declare(strict_types=1);

namespace App\Application\Auth\Enum;

/**
 * Тип контакта пользователя для auth-flow.
 */
enum ContactType: string
{
    case EMAIL = 'email';
    case PHONE = 'phone';
}
