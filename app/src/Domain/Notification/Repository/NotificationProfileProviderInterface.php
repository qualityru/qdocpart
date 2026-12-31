<?php

declare(strict_types=1);

namespace App\Domain\Notification\Repository;

use App\Domain\Notification\ValueObject\NotificationMailProfile;
use App\Domain\Notification\ValueObject\NotificationSmsProfile;

/**
 * Профили почты и SMS для отправки уведомлений.
 */
interface NotificationProfileProviderInterface
{
    public function getMailProfile(?string $profileId = null): NotificationMailProfile;

    public function getActiveSmsProfile(?string $profileId = null): ?NotificationSmsProfile;
}
