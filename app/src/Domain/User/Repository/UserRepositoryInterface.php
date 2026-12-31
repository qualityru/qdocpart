<?php

namespace App\Domain\User\Repository;

use App\Domain\User\Entity\User;
use App\Domain\Shared\ValueObject\Email;
use App\Domain\User\Exception\UserNotFoundException;

interface UserRepositoryInterface
{
    /**
     * Найти пользователя по email.
     *
     * @param Email $email
     * @return User
     * @throws UserNotFoundException если пользователь не найден
     */
    public function findByEmail(Email $email) : User;

    /**
     * Найти пользователя по телефону.
     *
     * @param string $phone
     * @return User
     * @throws UserNotFoundException если пользователь не найден
     */
    public function findByPhone(string $phone): User;

    /**
     * Найти пользователя по id.
     *
     * @param int $id
     * @return User
     * @throws UserNotFoundException если пользователь не найден
     */
    public function findById(int $id) : User;

    public function save(User $user): void;
}

?>