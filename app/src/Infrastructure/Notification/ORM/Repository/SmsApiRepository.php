<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification\ORM\Repository;

use App\Domain\Notification\Entity\SmsApi;
use App\Domain\Notification\Repository\SmsApiRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * ORM-репозиторий SMS-операторов (sms_api).
 */
/** @extends ServiceEntityRepository<SmsApi> */
final class SmsApiRepository extends ServiceEntityRepository implements SmsApiRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SmsApi::class);
    }

    public function findById(int $id): ?SmsApi
    {
        return $this->find($id);
    }

    public function findActive(): ?SmsApi
    {
        /** @var SmsApi|null $smsApi */
        $smsApi = $this->createQueryBuilder('s')
            ->where('s.active = :active')
            ->setParameter('active', true)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $smsApi;
    }
}
