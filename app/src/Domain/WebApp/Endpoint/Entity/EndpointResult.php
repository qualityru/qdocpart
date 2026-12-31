<?php

declare(strict_types=1);

namespace App\Domain\WebApp\Endpoint\Entity;

/**
 * Унифицированный доменный результат endpoint (AJAX, API; сериализация — JSON, XML и т.д.).
 * messageKey / errors — ключи i18n, не готовый UI-текст.
 */
final class EndpointResult
{
    /**
     * @param array<string, mixed>           $messageParams
     * @param mixed                          $data
     * @param list<array<string, mixed>>     $errors Элемент: messageKey (string), messageParams (?array), field (?string), code (?string)
     * @param array<string, mixed>|null      $meta
     */
    private function __construct(
        /** Успешен ли запрос (логический статус для envelope). */
        private bool $ok,
        /** Полезная нагрузка ответа (структура зависит от endpoint). */
        private mixed $data,
        /** Ключ i18n основного сообщения; перевод — на границе HTTP (JsonResponder и др.). */
        private ?string $messageKey,
        /** Параметры подстановки для messageKey (%param%). */
        private array $messageParams,
        /** Ошибки валидации: messageKey, messageParams, field, code — ключи, не UI-текст. */
        private array $errors,
        /** HTTP-код для Symfony Response; в тело сериализации не попадает. */
        private int $httpStatus,
        /** Готовый HTML-фрагмент (редкий ajax-сценарий вместо data). */
        private ?string $html,
        /** Стабильный машинный код ошибки (в первую очередь для API). */
        private ?string $errorCode,
        /** Служебные поля envelope (версия API и т.п.). */
        private ?array $meta,
    ) {}

    /**
     * @param array<string, mixed> $messageParams
     * @param array<string, mixed>|null $meta
     */
    public static function success(
        mixed $data = null,
        ?string $messageKey = null,
        array $messageParams = [],
        int $httpStatus = 200,
        ?array $meta = null,
    ): self {
        return new self(
            ok: true,
            data: $data,
            messageKey: $messageKey,
            messageParams: $messageParams,
            errors: [],
            httpStatus: $httpStatus,
            html: null,
            errorCode: null,
            meta: $meta,
        );
    }

    /**
     * @param array<string, mixed>       $messageParams
     * @param list<array<string, mixed>> $errors
     * @param array<string, mixed>|null  $meta
     */
    public static function failure(
        string $messageKey,
        int $httpStatus = 400,
        array $messageParams = [],
        array $errors = [],
        ?string $errorCode = null,
        mixed $data = null,
        ?array $meta = null,
    ): self {
        return new self(
            ok: false,
            data: $data,
            messageKey: $messageKey,
            messageParams: $messageParams,
            errors: $errors,
            httpStatus: $httpStatus,
            html: null,
            errorCode: $errorCode,
            meta: $meta,
        );
    }

    /**
     * @param array<string, mixed> $messageParams
     * @param array<string, mixed>|null $meta
     */
    public static function successWithHtml(
        string $html,
        ?string $messageKey = null,
        array $messageParams = [],
        int $httpStatus = 200,
        ?array $meta = null,
    ): self {
        return new self(
            ok: true,
            data: null,
            messageKey: $messageKey,
            messageParams: $messageParams,
            errors: [],
            httpStatus: $httpStatus,
            html: $html,
            errorCode: null,
            meta: $meta,
        );
    }

    public function isOk(): bool
    {
        return $this->ok;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    public function getMessageKey(): ?string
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

    /**
     * @return list<array<string, mixed>>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getHtml(): ?string
    {
        return $this->html;
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMeta(): ?array
    {
        return $this->meta;
    }
}
