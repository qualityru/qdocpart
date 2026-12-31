<?php

declare(strict_types=1);

namespace App\Application\WebApp\Api\Handler;

use App\Application\Notification\DTO\SendNotificationCommand;
use App\Application\Notification\SendNotificationHandler;
use App\Application\WebApp\Endpoint\DTO\ResolveEndpointResultInput;
use App\Application\WebApp\Endpoint\Handler\EndpointHandlerInterface;
use App\Domain\Notification\Exception\NotificationNotFoundException;
use App\Domain\Notification\ValueObject\NotificationChannelOverrides;
use App\Domain\Notification\ValueObject\NotificationRecipient;
use App\Domain\WebApp\Endpoint\Entity\EndpointResult;

/**
 * API: отправка системного уведомления (POST /api/v1/notifications/send).
 */
final class SendNotificationEndpointHandler implements EndpointHandlerInterface
{
    public function __construct(
        private SendNotificationHandler $handler,
    ) {}

    public function handle(ResolveEndpointResultInput $input): EndpointResult
    {
        $payload = $input->getBodyParams();
        $code = $payload['code'] ?? $payload['name'] ?? null;
        if (!is_string($code) || $code === '') {
            return EndpointResult::failure(
                'api.notification.send.error.missing_code',
                400,
                errorCode: 'missing_code',
            );
        }

        $variables = $payload['variables'] ?? $payload['vars'] ?? [];
        if (!is_array($variables)) {
            return EndpointResult::failure(
                'api.notification.send.error.invalid_variables',
                400,
                errorCode: 'invalid_variables',
            );
        }

        $recipientsResult = $this->buildRecipients($payload['recipients'] ?? $payload['persons'] ?? []);
        if ($recipientsResult instanceof EndpointResult) {
            return $recipientsResult;
        }

        if ($recipientsResult === []) {
            return EndpointResult::failure(
                'api.notification.send.error.missing_recipients',
                400,
                errorCode: 'missing_recipients',
            );
        }

        $attachments = $this->normalizeAttachments($payload['attachments'] ?? $payload['files'] ?? []);
        if ($attachments instanceof EndpointResult) {
            return $attachments;
        }

        $async = filter_var($payload['async'] ?? true, FILTER_VALIDATE_BOOL);

        $command = new SendNotificationCommand(
            code: $code,
            variables: $variables,
            recipients: $recipientsResult,
            attachments: $attachments,
            channelOverrides: $this->buildChannelOverrides($payload),
            mailProfileId: is_string($payload['mailProfileId'] ?? null) ? $payload['mailProfileId'] : null,
            smsProfileId: is_string($payload['smsProfileId'] ?? null) ? $payload['smsProfileId'] : null,
        );

        try {
            $result = $this->handler->send($command, async: $async);
        } catch (NotificationNotFoundException) {
            return EndpointResult::failure(
                'api.notification.send.error.not_found',
                404,
                messageParams: ['%code%' => $code],
                errorCode: 'notification_not_found',
            );
        }

        if ($result->queued) {
            return EndpointResult::success(
                data: ['queued' => true],
                messageKey: 'api.notification.send.success.queued',
                httpStatus: 202,
            );
        }

        return EndpointResult::success(
            data: [
                'success' => $result->success,
                'deliveries' => array_map(
                    static fn ($delivery) => [
                        'channel' => $delivery->channelCode,
                        'address' => $delivery->address,
                        'attempted' => $delivery->attempted,
                        'success' => $delivery->success,
                    ],
                    $result->deliveries,
                ),
            ],
            messageKey: $result->success
                ? 'api.notification.send.success.sent'
                : 'api.notification.send.error.partial_failure',
            httpStatus: $result->success ? 200 : 502,
        );
    }

    /**
     * @param mixed $rawRecipients
     *
     * @return list<NotificationRecipient>|EndpointResult
     */
    private function buildRecipients(mixed $rawRecipients): array|EndpointResult
    {
        if (!is_array($rawRecipients)) {
            return EndpointResult::failure(
                'api.notification.send.error.invalid_recipients',
                400,
                errorCode: 'invalid_recipients',
            );
        }

        $recipients = [];
        foreach ($rawRecipients as $rawRecipient) {
            if (!is_array($rawRecipient)) {
                continue;
            }

            $type = (string) ($rawRecipient['type'] ?? '');
            if ($type === NotificationRecipient::TYPE_USER) {
                $userId = filter_var($rawRecipient['user_id'] ?? $rawRecipient['userId'] ?? 0, FILTER_VALIDATE_INT);
                if ($userId !== false && $userId > 0) {
                    $recipients[] = NotificationRecipient::user($userId);
                }
                continue;
            }

            if ($type === NotificationRecipient::TYPE_EMAIL || $type === 'direct_contact') {
                $email = trim((string) ($rawRecipient['address'] ?? $rawRecipient['contacts']['email']['value'] ?? ''));
                if ($email !== '') {
                    $recipients[] = NotificationRecipient::email(
                        $email,
                        (bool) ($rawRecipient['confirmed'] ?? $rawRecipient['contacts']['email']['email_confirmed'] ?? false),
                    );
                }
                continue;
            }

            if ($type === NotificationRecipient::TYPE_PHONE) {
                $phone = trim((string) ($rawRecipient['address'] ?? $rawRecipient['contacts']['phone']['value'] ?? ''));
                if ($phone !== '') {
                    $recipients[] = NotificationRecipient::phone(
                        $phone,
                        (bool) ($rawRecipient['confirmed'] ?? $rawRecipient['contacts']['phone']['phone_confirmed'] ?? false),
                    );
                }
            }
        }

        return $recipients;
    }

    /**
     * @param mixed $rawAttachments
     *
     * @return list<array{path: string, name?: string}>|EndpointResult
     */
    private function normalizeAttachments(mixed $rawAttachments): array|EndpointResult
    {
        if (!is_array($rawAttachments)) {
            return [];
        }

        $attachments = [];
        foreach ($rawAttachments as $rawAttachment) {
            if (!is_array($rawAttachment)) {
                continue;
            }

            $path = trim((string) ($rawAttachment['path'] ?? ''));
            if ($path === '') {
                return EndpointResult::failure(
                    'api.notification.send.error.invalid_attachment',
                    400,
                    errorCode: 'invalid_attachment',
                );
            }

            $item = ['path' => $path];
            if (isset($rawAttachment['name']) && is_string($rawAttachment['name']) && $rawAttachment['name'] !== '') {
                $item['name'] = $rawAttachment['name'];
            }

            $attachments[] = $item;
        }

        return $attachments;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function buildChannelOverrides(array $payload): NotificationChannelOverrides
    {
        $overrides = $payload['channelOverrides'] ?? [];
        if (!is_array($overrides)) {
            return new NotificationChannelOverrides();
        }

        return new NotificationChannelOverrides(
            email: array_key_exists('email', $overrides) ? (bool) $overrides['email'] : null,
            sms: array_key_exists('sms', $overrides) ? (bool) $overrides['sms'] : null,
        );
    }
}
