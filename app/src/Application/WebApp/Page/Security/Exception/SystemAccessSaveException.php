<?php

namespace App\Application\WebApp\Page\Security\Exception;

final class SystemAccessSaveException extends \RuntimeException
{
    /**
     * @param array<string, scalar> $messageParams
     */
    public function __construct(
        private string $messageKey,
        private array $messageParams = [],
    ) {
        parent::__construct($messageKey);
    }

    public function getMessageKey(): string
    {
        return $this->messageKey;
    }

    /**
     * @return array<string, scalar>
     */
    public function getMessageParams(): array
    {
        return $this->messageParams;
    }
}
