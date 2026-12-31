<?php

declare(strict_types=1);

namespace App\Infrastructure\WebApp\Endpoint\Http;

use App\Application\Shared\UiTranslatorInterface;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Сериализует domain EndpointResult в Symfony JsonResponse: envelope JSON + перевод messageKey на границе HTTP.
 */
final class JsonResponder
{
    public function __construct(
        private UiTranslatorInterface $translator,
    ) {}

    public function toHttpResponse(EndpointResult $result): JsonResponse
    {
        return new JsonResponse(
            $this->buildPayload($result),
            $result->getHttpStatus(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(EndpointResult $result): array
    {
        $payload = [
            'ok' => $result->isOk(),
        ];

        $message = $this->translateMessage($result->getMessageKey(), $result->getMessageParams());
        if ($message !== null) {
            $payload['message'] = $message;
        }

        if ($result->getData() !== null) {
            $payload['data'] = $result->getData();
        }

        $html = $result->getHtml();
        if ($html !== null) {
            $payload['html'] = $html;
        }

        $errors = $this->translateErrors($result->getErrors());
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        $errorCode = $result->getErrorCode();
        if ($errorCode !== null && $errorCode !== '') {
            $payload['error'] = ['code' => $errorCode];
        }

        $meta = $result->getMeta();
        if ($meta !== null && $meta !== []) {
            $payload['meta'] = $meta;
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function translateMessage(?string $messageKey, array $parameters): ?string
    {
        if ($messageKey === null || $messageKey === '') {
            return null;
        }

        return $this->translator->trans($messageKey, $parameters);
    }

    /**
     * @param list<array<string, mixed>> $errors
     *
     * @return list<array<string, mixed>>
     */
    private function translateErrors(array $errors): array
    {
        $translated = [];

        foreach ($errors as $error) {
            $messageKey = $error['messageKey'] ?? null;
            if (!is_string($messageKey) || $messageKey === '') {
                continue;
            }

            $messageParams = $error['messageParams'] ?? [];
            if (!is_array($messageParams)) {
                $messageParams = [];
            }

            $item = [
                'message' => $this->translator->trans($messageKey, $messageParams),
            ];

            if (isset($error['field']) && is_string($error['field']) && $error['field'] !== '') {
                $item['field'] = $error['field'];
            }

            if (isset($error['code']) && is_string($error['code']) && $error['code'] !== '') {
                $item['code'] = $error['code'];
            }

            $translated[] = $item;
        }

        return $translated;
    }
}
