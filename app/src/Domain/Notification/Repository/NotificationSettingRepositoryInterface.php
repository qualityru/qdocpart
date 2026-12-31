<?php

declare(strict_types=1);

namespace App\Domain\Notification\Repository;

use App\Domain\Notification\Entity\NotificationSetting;

/**
 * Чтение шаблонов системных уведомлений из notifications_settings.
 */
interface NotificationSettingRepositoryInterface
{
    public function findByName(string $name): ?NotificationSetting;
}
