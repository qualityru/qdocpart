<?php

namespace App\Infrastructure\User\ORM\Repository;

use App\Domain\User\Entity\UserProfileField;
use App\Domain\User\Repository\UserProfileFieldRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class UserProfileFieldRepository extends ServiceEntityRepository implements UserProfileFieldRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserProfileField::class);
    }

    public function findAll(): array
    {
        return $this->createQueryBuilder('f')
            ->orderBy('f.order', 'ASC')
            ->addOrderBy('f.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAdditionalFields(): array
    {
        return $this->createQueryBuilder('f')
            ->where('f.mainFlag = :mainFlag')
            ->setParameter('mainFlag', false)
            ->orderBy('f.order', 'ASC')
            ->addOrderBy('f.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByName(string $name): ?UserProfileField
    {
        $field = $this->findOneBy(['name' => $name]);

        return $field instanceof UserProfileField ? $field : null;
    }
}
