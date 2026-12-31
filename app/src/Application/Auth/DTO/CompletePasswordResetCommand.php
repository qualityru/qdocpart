<?php

declare(strict_types=1);

namespace App\Application\Auth\DTO;

use App\Application\Auth\Enum\ContactType;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Завершение сброса пароля: проверка кода и установка нового пароля.
 */
final readonly class CompletePasswordResetCommand
{
    public function __construct(
        public WebPageArea $area,
        public ContactType $contactType,
        public string $contact,
        public string $code,
        public string $password,
        public string $passwordConfirm,
    ) {}
}
