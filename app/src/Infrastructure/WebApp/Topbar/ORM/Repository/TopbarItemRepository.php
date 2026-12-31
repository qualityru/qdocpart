<?php

namespace App\Infrastructure\WebApp\Topbar\ORM\Repository;

use App\Domain\WebApp\Topbar\Entity\TopbarItem;
use App\Domain\WebApp\Topbar\Repository\TopbarItemRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<TopbarItem> */
class TopbarItemRepository extends ServiceEntityRepository implements TopbarItemRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TopbarItem::class);
    }

    public function findAllEnabledOrdered(): array
    {
        /** @var list<TopbarItem> $items */
        $items = $this->createQueryBuilder('t')
            ->where('t.enabled = :enabled')
            ->setParameter('enabled', true)
            ->orderBy('t.sortOrder', 'ASC')
            ->getQuery()
            ->getResult();

        return $items;
    }
}
