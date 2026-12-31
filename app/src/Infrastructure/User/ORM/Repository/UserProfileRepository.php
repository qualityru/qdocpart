<?php

namespace App\Infrastructure\User\ORM\Repository;

use App\Domain\User\Model\UserProfile;
use App\Domain\User\Repository\UserProfileRepositoryInterface;
use App\Infrastructure\User\ORM\Entity\UserProfileEntry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class UserProfileRepository extends ServiceEntityRepository implements UserProfileRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserProfileEntry::class);
    }

    public function findByUserId(int $userId): UserProfile
    {
        /** @var UserProfileEntry[] $entries */
        $entries = $this->createQueryBuilder('p')
            ->where('p.userId = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getResult();

        $values = [];
        foreach ($entries as $entry) {
            $values[$entry->getDataKey()] = $entry->getDataValue();
        }

        return new UserProfile($userId, $values);
    }

    public function save(UserProfile $profile): void
    {
        $em = $this->getEntityManager();
        $userId = $profile->getUserId();

        $this->deleteByUserId($userId);

        foreach ($profile->getValues() as $dataKey => $dataValue) {
            $entry = (new UserProfileEntry())
                ->setUserId($userId)
                ->setDataKey($dataKey)
                ->setDataValue($dataValue);

            $em->persist($entry);
        }

        $em->flush();
    }

    public function deleteByUserId(int $userId): void
    {
        $this->createQueryBuilder('p')
            ->delete()
            ->where('p.userId = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->execute();
    }
}
