<?php

namespace App\Infrastructure\WebApp\Page\ORM\Repository;

use App\Application\WebApp\Page\Security\ContentAccessRepositoryInterface;
use App\Infrastructure\WebApp\Page\ORM\Entity\ContentAccess;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class ContentAccessRepository extends ServiceEntityRepository implements ContentAccessRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContentAccess::class);
    }

    public function findAllowedGroupIdsByContentId(int $contentId): array
    {
        $groupIds = $this->createQueryBuilder('ca')
            ->select('ca.groupId')
            ->where('ca.contentId = :contentId')
            ->andWhere('ca.groupId IS NOT NULL')
            ->setParameter('contentId', $contentId)
            ->getQuery()
            ->getSingleColumnResult();

        return array_values(array_map('intval', $groupIds));
    }

    public function findAllowedGroupIdsByContentIds(array $contentIds): array
    {
        if ($contentIds === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('ca')
            ->select('ca.contentId AS contentId', 'ca.groupId AS groupId')
            ->where('ca.contentId IN (:contentIds)')
            ->andWhere('ca.groupId IS NOT NULL')
            ->setParameter('contentIds', $contentIds)
            ->getQuery()
            ->getScalarResult();

        $byContentId = [];
        foreach ($rows as $row) {
            $byContentId[(int) $row['contentId']][] = (int) $row['groupId'];
        }

        return $byContentId;
    }
}
