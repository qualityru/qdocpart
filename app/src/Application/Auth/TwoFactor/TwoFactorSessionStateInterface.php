<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor;

use App\Application\Auth\Enum\ContactType;
use App\Domain\WebApp\Page\Enum\WebPageArea;

/**
 * Порт: чтение и запись состояния 2FA (контракт session keys, см. doc/2FA.md).
 */
interface TwoFactorSessionStateInterface
{
    public function isVerified(WebPageArea $area): bool;

    public function setVerified(WebPageArea $area, bool $verified): void;

    public function getLoginContactType(WebPageArea $area): ?ContactType;

    public function setLoginContactType(WebPageArea $area, ContactType $contactType): void;

    public function getMethod(WebPageArea $area): ?string;

    public function setMethod(WebPageArea $area, string $method): void;

    public function getCodeHash(WebPageArea $area): ?string;

    public function setCodeHash(WebPageArea $area, string $hash): void;

    public function getCodeTime(WebPageArea $area): ?int;

    public function setCodeTime(WebPageArea $area, int $time): void;

    public function getAttempts(WebPageArea $area): int;

    public function setAttempts(WebPageArea $area, int $attempts): void;

    public function incrementAttempts(WebPageArea $area): int;

    public function getSendLockExpired(WebPageArea $area): int;

    public function setSendLockExpired(WebPageArea $area, int $timestamp): void;

    /** Сбрасывает OTP-состояние (не verified и не loginContactType). */
    public function clearOtpState(WebPageArea $area): void;

    /** URL-путь после login+2FA (legacy deep link, см. redirect на login). */
    public function getPostAuthRedirectPath(WebPageArea $area): ?string;

    public function setPostAuthRedirectPath(WebPageArea $area, string $path): void;

    /** Читает и удаляет сохранённый post-auth redirect. */
    public function takePostAuthRedirectPath(WebPageArea $area): ?string;

    /** Полный сброс 2FA-ключей зоны (logout). */
    public function clearAll(WebPageArea $area): void;
}
