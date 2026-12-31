<?php

namespace App\Domain\User\Exception;

final class UserNotFoundException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('User not found');
    }
}

?>