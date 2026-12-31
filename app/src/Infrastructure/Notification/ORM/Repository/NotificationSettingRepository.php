<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification\ORM\Repository;

use App\Domain\Notification\Entity\NotificationSetting;
use App\Domain\Notification\Repository\NotificationSettingRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * ORM-репозиторий шаблонов системных уведомлений (notifications_settings).
 */
/** @extends ServiceEntityRepository<NotificationSetting> */
final class NotificationSettingRepository extends ServiceEntityRepository implements NotificationSettingRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NotificationSetting::class);
    }

    public function findByName(string $name): ?NotificationSetting
    {
        /** @var NotificationSetting|null $setting */
        $setting = $this->createQueryBuilder('s')
            ->where('s.name = :name')
            ->setParameter('name', $name)
            ->getQuery()
            ->getOneOrNullResult();

        return $setting;
    }
}
