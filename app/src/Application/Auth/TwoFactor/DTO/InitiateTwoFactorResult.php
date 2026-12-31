<?php

declare(strict_types=1);

namespace App\Application\Auth\TwoFactor\DTO;

/**
 * Результат инициации OTP 2FA.
 */
final readonly class InitiateTwoFactorResult
{
    /**
     * @param array<string, scalar|null> $flashMessageParams
     */
    public function __construct(
        public bool $sent,
        public string $flashType,
        public string $flashMessageKey,
        public array $flashMessageParams = [],
        public ?string $hintMessageKey = null,
    ) {}

    /**
     * @param array<string, scalar|null> $flashMessageParams
     */
    public static function flash(
        string $flashType,
        string $flashMessageKey,
        array $flashMessageParams = [],
        ?string $hintMessageKey = null,
        bool $sent = false,
    ): self {
        return new self($sent, $flashType, $flashMessageKey, $flashMessageParams, $hintMessageKey);
    }

    /** OTP уже в session — форму показываем без повторной отправки и flash. */
    public static function pageReady(string $hintMessageKey): self
    {
        return new self(false, '', '', [], $hintMessageKey);
    }
}
