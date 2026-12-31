<?php

namespace App\Infrastructure\WebApp\Page\ORM\Repository;

use App\Domain\WebApp\Page\Entity\Content;
use App\Domain\WebApp\Page\Repository\ContentRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class ContentRepository extends ServiceEntityRepository implements ContentRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Content::class);
    }

    public function findByUrl(string $url): ?Content
    {
        return $this->findOneBy(['url' => $url]);
    }

    public function findMain(): ?Content
    {
        return $this->findOneBy(['mainFlag' => true]);
    }

    public function findByUrls(array $urls, bool $isFrontend): array
    {
        if ($urls === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('c')
            ->where('c.url IN (:urls)')
            ->andWhere('c.isFrontend = :isFrontend')
            ->setParameter('urls', $urls)
            ->setParameter('isFrontend', $isFrontend)
            ->getQuery()
            ->getResult();

        $byUrl = [];
        foreach ($rows as $content) {
            $byUrl[(string) $content->getUrl()] = $content;
        }

        return $byUrl;
    }
}

