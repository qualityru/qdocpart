<?php

namespace App\Infrastructure\User\ORM\Repository;

use App\Domain\User\Entity\UserType;
use App\Domain\User\Exception\UserTypeNotFoundException;
use App\Domain\User\Repository\UserTypeRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class UserTypeRepository extends ServiceEntityRepository implements UserTypeRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserType::class);
    }

    public function findAll(): array
    {
        return $this->createQueryBuilder('t')
            ->orderBy('t.order', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findById(int $id): UserType
    {
        $userType = $this->find($id);
        if (!$userType instanceof UserType) {
            throw new UserTypeNotFoundException($id);
        }

        return $userType;
    }
}
