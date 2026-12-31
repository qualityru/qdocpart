<?php

declare(strict_types=1);

namespace App\Infrastructure\User\ORM\Repository;

use App\Domain\User\Entity\ApiKey;
use App\Domain\User\Repository\ApiKeyRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ApiKey> */
final class ApiKeyRepository extends ServiceEntityRepository implements ApiKeyRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiKey::class);
    }

    public function findActiveByKeyHash(string $keyHash): ?ApiKey
    {
        /** @var ApiKey|null $apiKey */
        $apiKey = $this->createQueryBuilder('k')
            ->where('k.keyHash = :keyHash')
            ->andWhere('k.active = :active')
            ->setParameter('keyHash', $keyHash)
            ->setParameter('active', true)
            ->getQuery()
            ->getOneOrNullResult();

        return $apiKey;
    }

    public function save(ApiKey $apiKey): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->persist($apiKey);
        $entityManager->flush();
    }
}
