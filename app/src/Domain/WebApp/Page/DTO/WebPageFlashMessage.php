<?php

namespace App\Domain\WebApp\Page\DTO;

use App\Domain\WebApp\Page\Enum\WebPageFlashType;

/**
 * Одно flash-сообщение для показа после редиректа.
 * messageKey - ключ i18n, не готовый UI-текст: перевод выполняется на границе HTTP.
 */
final class WebPageFlashMessage
{
    /**
     * @param array<string, mixed> $messageParams параметры подстановки для messageKey (%param%)
     */
    public function __construct(
        private WebPageFlashType $type,
        private string $messageKey,
        private array $messageParams = [],
    ) {}

    /**
     * @param array<string, mixed> $messageParams
     */
    public static function success(string $messageKey, array $messageParams = []): self
    {
        return new self(WebPageFlashType::SUCCESS, $messageKey, $messageParams);
    }

    /**
     * @param array<string, mixed> $messageParams
     */
    public static function danger(string $messageKey, array $messageParams = []): self
    {
        return new self(WebPageFlashType::DANGER, $messageKey, $messageParams);
    }

    public function getType(): WebPageFlashType
    {
        return $this->type;
    }

    public function getMessageKey(): string
    {
        return $this->messageKey;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMessageParams(): array
    {
        return $this->messageParams;
    }
}
