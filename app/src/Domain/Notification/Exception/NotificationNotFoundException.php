<?php

declare(strict_types=1);

namespace App\Domain\Notification\Exception;

/**
 * Уведомление с указанным кодом не найдено в notifications_settings.
 */
final class NotificationNotFoundException extends \RuntimeException
{
    public function __construct(string $code)
    {
        parent::__construct(sprintf('Notification "%s" not found.', $code));
    }
}
