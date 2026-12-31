<?php

namespace App\Domain\User\Exception;

final class UserTypeNotFoundException extends \RuntimeException
{
    public function __construct(int $id)
    {
        parent::__construct(sprintf('User type not found: %d', $id));
    }
}
