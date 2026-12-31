<?php
namespace App\Infrastructure\User\ORM\Repository;

use App\Domain\User\Entity\UserGroup;
use App\Domain\User\Repository\UserGroupRepositoryInterface;
use App\Infrastructure\User\ORM\Entity\UserGroupBind;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class UserGroupRepository extends ServiceEntityRepository implements UserGroupRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        // parent::construct автоматически подставляет EntityManager и класс сущности
        parent::__construct($registry, UserGroup::class);
    }

    
    public function findAllByUserId(int $userId): array
    {
        $subQuery = $this->getEntityManager()
            ->createQueryBuilder()
            ->select('ugb.groupId')
            ->from(UserGroupBind::class, 'ugb')
            ->where('ugb.userId = :userId');

        $queryBuilder = $this->createQueryBuilder('g');

        return $queryBuilder
            ->where($queryBuilder->expr()->in('g.id', $subQuery->getDQL()))
            ->setParameter('userId', $userId)
            ->orderBy('g.order', 'ASC')
            ->addOrderBy('g.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}