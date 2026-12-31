<?php

namespace App\Infrastructure\WebApp\Page\ORM\Repository;

use App\Application\WebApp\Page\Security\SystemAccessRepositoryInterface;
use App\Domain\User\Entity\UserGroup;
use App\Infrastructure\WebApp\Page\ORM\Entity\SystemAccess;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class SystemAccessRepository extends ServiceEntityRepository implements SystemAccessRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SystemAccess::class);
    }

    public function findAllowedGroupIdsByRouteName(string $routeName): array
    {
        $groupIds = $this->createQueryBuilder('sa')
            ->select('g.id')
            ->innerJoin('sa.group', 'g')
            ->where('sa.routeName = :routeName')
            ->setParameter('routeName', $routeName)
            ->getQuery()
            ->getSingleColumnResult();

        return array_values(array_map('intval', $groupIds));
    }

    public function findAllowedGroupIdsByRouteNames(array $routeNames): array
    {
        if ($routeNames === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('sa')
            ->select('sa.routeName AS routeName', 'g.id AS groupId')
            ->innerJoin('sa.group', 'g')
            ->where('sa.routeName IN (:routeNames)')
            ->setParameter('routeNames', $routeNames)
            ->getQuery()
            ->getScalarResult();

        $byRouteName = [];
        foreach ($rows as $row) {
            $byRouteName[(string) $row['routeName']][] = (int) $row['groupId'];
        }

        return $byRouteName;
    }

    public function replaceAllowedGroupIdsByRouteNames(array $accessByRoute): void
    {
        if ($accessByRoute === []) {
            return;
        }

        $entityManager = $this->getEntityManager();
        $entityManager->wrapInTransaction(function () use ($accessByRoute, $entityManager): void {
            foreach ($accessByRoute as $routeName => $groupIds) {
                $this->createQueryBuilder('sa')
                    ->delete()
                    ->where('sa.routeName = :routeName')
                    ->setParameter('routeName', $routeName)
                    ->getQuery()
                    ->execute();

                foreach (array_values(array_unique(array_map('intval', $groupIds))) as $groupId) {
                    $access = new SystemAccess();
                    $access->setRouteName($routeName);
                    $access->setGroup($entityManager->getReference(UserGroup::class, $groupId));
                    $entityManager->persist($access);
                }
            }

            $entityManager->flush();
        });
    }
}
