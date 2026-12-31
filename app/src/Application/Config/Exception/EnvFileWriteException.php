<?php

declare(strict_types=1);

namespace App\Application\Config\Exception;

/**
 * Ошибка записи ENV-параметров: ключ сообщения и параметры подстановки для i18n.
 */
final class EnvFileWriteException extends \RuntimeException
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
