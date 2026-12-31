<?php
namespace App\Infrastructure\User\ORM\Repository;

use App\Domain\User\Entity\User;
use App\Domain\User\Repository\UserRepositoryInterface;
use App\Domain\User\Repository\UserGroupRepositoryInterface;
use App\Domain\Shared\ValueObject\Email;
use App\Domain\User\Exception\UserNotFoundException;


use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class UserRepository extends ServiceEntityRepository implements UserRepositoryInterface
{
    public function __construct(ManagerRegistry $registry, private UserGroupRepositoryInterface $userGroupRepository)
    {
        // parent::construct автоматически подставляет EntityManager и класс сущности
        parent::__construct($registry, User::class);
    }


    public function findByEmail(Email $email): User
    {
        return $this->getUserOrFail(['email' => $email]);
    }

    public function findByPhone(string $phone): User
    {
        $phone = trim($phone);

        $user = $this->findOneBy(['phone' => $phone]);
        if ($user !== null) {
            $this->hydrateUserGroups($user);

            return $user;
        }

        $digits = $this->extractPhoneDigits($phone);
        if ($digits === '') {
            throw new UserNotFoundException();
        }

        // Legacy: в БД телефон может быть с пробелами/скобками, маска на форме шлёт +7XXXXXXXXXX.
        $userIds = $this->getEntityManager()->getConnection()->fetchFirstColumn(
            <<<'SQL'
                SELECT user_id
                FROM users
                WHERE phone IS NOT NULL
                  AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, '+', ''), ' ', ''), '-', ''), '(', ''), ')', '') = :digits
                LIMIT 2
            SQL,
            ['digits' => $digits],
        );

        if (count($userIds) !== 1) {
            throw new UserNotFoundException();
        }

        return $this->findById((int) $userIds[0]);
    }

    /** Цифры номера для сопоставления независимо от форматирования в БД. */
    private function extractPhoneDigits(string $phone): string
    {
        return preg_replace('/\D/', '', $phone) ?? '';
    }

    public function findById(int $id): User
    {
        return $this->getUserOrFail(['id' => $id]);
    }


    private function getUserOrFail(array $criteria): User
    {
        $user = $this->findOneBy($criteria);

        if (!$user) {
            throw new UserNotFoundException();
        }

        $this->hydrateUserGroups($user);

        return $user;
    }

    public function save(User $user): void
    {
        $em = $this->getEntityManager();
        $em->persist($user);
        $em->flush();
    }

    private function hydrateUserGroups(User $user): void
    {
        $groups = $this->userGroupRepository->findAllByUserId($user->getId());

        foreach ($groups as $group) {
            $user->addGroupId($group->getId());
        }
    }
}