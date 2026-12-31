<?php

declare(strict_types=1);

namespace App\Application\Auth\DTO;

use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Запрос на отправку инструкции по сбросу пароля.
 */
final readonly class RequestPasswordResetCommand
{
    public function __construct(
        public WebPageArea $area,
        public string $contact,
    ) {}
}
