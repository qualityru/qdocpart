<?php

namespace App\Domain\User\Exception;

final class UserProfileValidationException extends \RuntimeException
{
    /**
     * @param array<string, string> $fieldErrors
     */
    public function __construct(
        private array $fieldErrors,
    ) {
        parent::__construct('User profile validation failed');
    }

    /**
     * @return array<string, string>
     */
    public function getFieldErrors(): array
    {
        return $this->fieldErrors;
    }
}
