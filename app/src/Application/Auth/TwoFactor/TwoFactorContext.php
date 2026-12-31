<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

use App\Application\Auth\Enum\ContactType;
use App\Domain\User\Entity\User;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Контекст вызова провайдера 2FA (зона, пользователь, канал входа).
 */
final readonly class TwoFactorContext
{
    public function __construct(
        public WebPageArea $area,
        public User $user,
        public ContactType $loginContactType,
    ) {}
}
