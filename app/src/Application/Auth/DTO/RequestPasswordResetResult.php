<?php

declare(strict_types=1);

namespace App\Application\Auth\DTO;

/**
 * Результат запроса сброса пароля для HTTP-слоя (flash + repopulate формы).
 */
final readonly class RequestPasswordResetResult
{
    /**
     * @param array<string, scalar|null> $flashMessageParams
     * @param array<string, scalar|null> $redirectRouteParams
     */
    public function __construct(
        public string $flashType,
        public string $flashMessageKey,
        public array $flashMessageParams = [],
        public string $contact = '',
        public ?string $redirectRoute = null,
        public array $redirectRouteParams = [],
    ) {}

    /**
     * @param array<string, scalar|null> $flashMessageParams
     * @param array<string, scalar|null> $redirectRouteParams
     */
    public static function flash(
        string $flashType,
        string $flashMessageKey,
        array $flashMessageParams = [],
        string $contact = '',
        ?string $redirectRoute = null,
        array $redirectRouteParams = [],
    ): self {
        return new self(
            $flashType,
            $flashMessageKey,
            $flashMessageParams,
            $contact,
            $redirectRoute,
            $redirectRouteParams,
        );
    }
}
