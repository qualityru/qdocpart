<?php

declare(strict_types=1);

namespace App\Domain\Notification\Repository;

use App\Domain\Notification\Entity\SmsApi;

/**
 * Чтение SMS-операторов из sms_api.
 */
interface SmsApiRepositoryInterface
{
    public function findById(int $id): ?SmsApi;

    public function findActive(): ?SmsApi;
}
