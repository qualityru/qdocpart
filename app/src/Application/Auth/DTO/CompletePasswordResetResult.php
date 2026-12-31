<?php

declare(strict_types=1);

namespace App\Application\Auth\DTO;

use App\Application\Auth\Enum\ContactType;

/**
 * Результат завершения сброса пароля.
 */
final readonly class CompletePasswordResetResult
{
    /**
     * @param array<string, scalar|null> $flashMessageParams
     */
    public function __construct(
        public string $flashType,
        public string $flashMessageKey,
        public array $flashMessageParams = [],
        public ?string $redirectRoute = null,
        public ContactType $contactType = ContactType::EMAIL,
        public string $contact = '',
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
        ContactType $contactType = ContactType::EMAIL,
        string $contact = '',
        string $code = '',
    ): self {
        return new self(
            $flashType,
            $flashMessageKey,
            $flashMessageParams,
            $redirectRoute,
            $contactType,
            $contact,
            $code,
        );
    }
}
