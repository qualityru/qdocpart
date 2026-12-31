<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor\DTO;

/**
 * Результат проверки кода 2FA.
 */
final readonly class VerifyTwoFactorResult
{
    /**
     * @param array<string, scalar|null> $flashMessageParams
     */
    public function __construct(
        public bool $verified,
        public string $flashType,
        public string $flashMessageKey,
        public array $flashMessageParams = [],
        public ?string $redirectRoute = null,
        public ?string $redirectPath = null,
        public bool $logoutRequired = false,
        public string $code = '',
    ) {}

    /**
     * @param array<string, scalar|null> $flashMessageParams
     */
    public static function flash(
        string $flashType,
        string $flashMessageKey,
        array $flashMessageParams = [],
        ?string $redirectRoute = null,
        ?string $redirectPath = null,
        bool $verified = false,
        bool $logoutRequired = false,
        string $code = '',
    ): self {
        return new self($verified, $flashType, $flashMessageKey, $flashMessageParams, $redirectRoute, $redirectPath, $logoutRequired, $code);
    }
}
