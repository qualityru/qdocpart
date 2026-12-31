<?php

namespace App\Infrastructure\User\Security;

use Symfony\Component\PasswordHasher\PasswordHasherInterface;

class LegacyPasswordHasher implements PasswordHasherInterface
{
    public function __construct(private string $secretSuccession) {}

    public function hash(string $plainPassword): string
    {
        return md5($plainPassword . $this->secretSuccession);
    }

    public function verify(string $hashedPassword, string $plainPassword): bool
    {
        return $hashedPassword === md5($plainPassword . $this->secretSuccession);
    }

    public function needsRehash(string $hashedPassword): bool
    {
        return false; // пока не мигрируем
    }
}

?>